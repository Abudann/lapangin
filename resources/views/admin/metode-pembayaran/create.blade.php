@extends('layouts.admin')

@section('eyebrow', 'Data master · Metode Pembayaran')
@section('title', 'Tambah Metode Pembayaran')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('admin.metode-pembayaran.index') }}" class="btn-link !text-ink-secondary hover:!text-ink">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar metode pembayaran
        </a>

        <section class="panel mt-4 p-6">
            <form action="{{ route('admin.metode-pembayaran.store') }}" method="POST">
                @csrf
                @include('admin.metode-pembayaran._form')

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-hairline pt-4">
                    <a href="{{ route('admin.metode-pembayaran.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary">Simpan metode</button>
                </div>
            </form>
        </section>
    </div>
@endsection
