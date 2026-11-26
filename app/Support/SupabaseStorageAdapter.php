<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;

/**
 * Flysystem adapter ringan untuk Supabase Storage REST API.
 * Digunakan sebagai backend disk `public` saat aplikasi berjalan di container stateless (Vercel).
 */
class SupabaseStorageAdapter implements FilesystemAdapter
{
    private string $baseUrl;

    private string $apiKey;

    private string $bucket;

    public function __construct(string $baseUrl, string $apiKey, string $bucket)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->bucket = trim($bucket, '/');
    }

    public function getUrl(string $path): string
    {
        return "{$this->baseUrl}/storage/v1/object/public/{$this->bucket}/{$this->encodePath($path)}";
    }

    public function fileExists(string $path): bool
    {
        $response = $this->client()->head(
            "{$this->baseUrl}/storage/v1/object/authenticated/{$this->bucket}/{$this->encodePath($path)}"
        );

        return $response->successful();
    }

    public function directoryExists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mimeType = $this->detectMimeType($path, $contents);

        $response = $this->client()
            ->withHeaders(['x-upsert' => 'true'])
            ->withBody($contents, $mimeType)
            ->post("{$this->baseUrl}/storage/v1/object/{$this->bucket}/{$this->encodePath($path)}");

        if ($response->failed()) {
            throw UnableToWriteFile::atLocation(
                $path,
                "Supabase Storage upload gagal (HTTP {$response->status()}): {$response->body()}"
            );
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $binary = stream_get_contents($contents);
        if ($binary === false) {
            throw UnableToWriteFile::atLocation($path, 'Gagal membaca stream berkas unggahan.');
        }

        $this->write($path, $binary, $config);
    }

    public function read(string $path): string
    {
        $response = $this->client()->get(
            "{$this->baseUrl}/storage/v1/object/authenticated/{$this->bucket}/{$this->encodePath($path)}"
        );

        if ($response->failed()) {
            throw UnableToReadFile::fromLocation($path, "HTTP {$response->status()}");
        }

        return $response->body();
    }

    public function readStream(string $path)
    {
        $contents = $this->read($path);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw UnableToReadFile::fromLocation($path, 'Gagal membuka stream memori.');
        }

        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $normalized = ltrim($path, '/');
        if ($normalized === '') {
            return;
        }

        $response = $this->client()->delete(
            "{$this->baseUrl}/storage/v1/object/{$this->bucket}",
            ['prefixes' => [$normalized]]
        );

        if ($response->failed() && $response->status() !== 404) {
            throw UnableToDeleteFile::atLocation($path, "HTTP {$response->status()}");
        }
    }

    public function deleteDirectory(string $path): void
    {
        // Bucket Supabase berbasis prefix; penghapusan direktori tidak digunakan oleh aplikasi.
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Direktori dibuat otomatis oleh Supabase Storage saat objek ditulis.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Visibilitas diatur di level bucket publik Supabase.
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, visibility: 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        $meta = $this->fetchMetadata($path);

        return new FileAttributes($path, mimeType: $meta['mimeType']);
    }

    public function lastModified(string $path): FileAttributes
    {
        $meta = $this->fetchMetadata($path);

        return new FileAttributes($path, lastModified: $meta['lastModified']);
    }

    public function fileSize(string $path): FileAttributes
    {
        $meta = $this->fetchMetadata($path);

        return new FileAttributes($path, fileSize: $meta['fileSize']);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $response = $this->client()->post(
            "{$this->baseUrl}/storage/v1/object/list/{$this->bucket}",
            [
                'prefix' => trim($path, '/'),
                'limit' => 100,
                'offset' => 0,
            ]
        );

        if ($response->failed()) {
            return [];
        }

        $prefix = trim($path, '/');
        $items = [];
        foreach ($response->json() ?? [] as $entry) {
            if (! is_array($entry) || empty($entry['name'])) {
                continue;
            }
            $fullPath = $prefix !== '' ? "{$prefix}/{$entry['name']}" : $entry['name'];
            $items[] = new FileAttributes(
                $fullPath,
                fileSize: isset($entry['metadata']['size']) ? (int) $entry['metadata']['size'] : null,
                mimeType: $entry['metadata']['mimetype'] ?? null,
            );
        }

        return $items;
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $response = $this->client()->post(
            "{$this->baseUrl}/storage/v1/object/move",
            [
                'bucketId' => $this->bucket,
                'sourceKey' => ltrim($source, '/'),
                'destinationKey' => ltrim($destination, '/'),
            ]
        );

        if ($response->failed()) {
            throw UnableToMoveFile::fromLocationTo($source, $destination);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $response = $this->client()->post(
            "{$this->baseUrl}/storage/v1/object/copy",
            [
                'bucketId' => $this->bucket,
                'sourceKey' => ltrim($source, '/'),
                'destinationKey' => ltrim($destination, '/'),
            ]
        );

        if ($response->failed()) {
            throw UnableToCopyFile::fromLocationTo($source, $destination);
        }
    }

    /**
     * @return array{fileSize: ?int, mimeType: ?string, lastModified: ?int}
     */
    private function fetchMetadata(string $path): array
    {
        $response = $this->client()->head(
            "{$this->baseUrl}/storage/v1/object/authenticated/{$this->bucket}/{$this->encodePath($path)}"
        );

        if ($response->failed()) {
            throw UnableToRetrieveMetadata::create($path, 'metadata', "HTTP {$response->status()}");
        }

        $lastMod = $response->header('Last-Modified');

        return [
            'fileSize' => $response->header('Content-Length') !== '' ? (int) $response->header('Content-Length') : null,
            'mimeType' => $response->header('Content-Type') ?: null,
            'lastModified' => $lastMod ? (strtotime($lastMod) ?: null) : null,
        ];
    }

    private function client()
    {
        return Http::timeout(20)->withHeaders([
            'Authorization' => "Bearer {$this->apiKey}",
            'apikey' => $this->apiKey,
        ]);
    }

    private function encodePath(string $path): string
    {
        $segments = array_filter(explode('/', ltrim($path, '/')), fn (string $s) => $s !== '');

        return implode('/', array_map('rawurlencode', $segments));
    }

    private function detectMimeType(string $path, string $contents): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_buffer($finfo, $contents);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return $detected;
                }
            }
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };
    }
}
