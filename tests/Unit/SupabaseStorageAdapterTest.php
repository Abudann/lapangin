<?php

namespace Tests\Unit;

use App\Support\SupabaseStorageAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Filesystem;
use Tests\TestCase;

class SupabaseStorageAdapterTest extends TestCase
{
    public function test_supabase_storage_adapter_handles_upload_url_exists_and_delete(): void
    {
        Http::fake([
            'https://demo.supabase.co/storage/v1/object/lapangin-media/bukti-transfer/test.png' => Http::response(['Key' => 'lapangin-media/bukti-transfer/test.png'], 200),
            'https://demo.supabase.co/storage/v1/object/authenticated/lapangin-media/bukti-transfer/test.png' => Http::response('png-bytes', 200),
            'https://demo.supabase.co/storage/v1/object/authenticated/lapangin-media/bukti-transfer/missing.png' => Http::response(['error' => 'not_found'], 400),
            'https://demo.supabase.co/storage/v1/object/lapangin-media' => Http::response([['name' => 'bukti-transfer/test.png']], 200),
        ]);

        $adapter = new SupabaseStorageAdapter(
            baseUrl: 'https://demo.supabase.co',
            apiKey: 'test-service-key',
            bucket: 'lapangin-media',
        );

        $disk = new FilesystemAdapter(new Filesystem($adapter), $adapter);

        $this->assertTrue($disk->put('bukti-transfer/test.png', 'png-bytes'));
        $this->assertTrue($disk->exists('bukti-transfer/test.png'));
        $this->assertFalse($disk->exists('bukti-transfer/missing.png'));
        $this->assertSame(
            'https://demo.supabase.co/storage/v1/object/public/lapangin-media/bukti-transfer/test.png',
            $disk->url('bukti-transfer/test.png')
        );
        $this->assertSame('png-bytes', $disk->get('bukti-transfer/test.png'));
        $this->assertTrue($disk->delete('bukti-transfer/test.png'));

        Http::assertSentCount(5);
    }
}
