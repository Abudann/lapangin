@extends('layouts.admin')

@section('eyebrow', 'Data master · Kategori')
@section('title', 'Ubah Kategori: ' . $kategori->nama_kategori)

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('admin.kategori.index') }}" class="btn-link !text-ink-secondary hover:!text-ink">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar kategori
        </a>

        <section class="panel mt-4 p-6">
            <form action="{{ route('admin.kategori.update', $kategori) }}" method="POST">
                @csrf
                @method('PUT')
                @include('admin.kategori._form')

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-hairline pt-4">
                    <a href="{{ route('admin.kategori.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary">Perbarui kategori</button>
                </div>
            </form>
        </section>
    </div>
@endsection
