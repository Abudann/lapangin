@extends('layouts.admin')

@section('eyebrow', 'Data master · Lapangan')
@section('title', 'Ubah Lapangan: ' . $lapangan->nama_lapangan)

@section('content')
    <div class="max-w-3xl">
        <a href="{{ route('admin.lapangan.index') }}" class="btn-link !text-ink-secondary hover:!text-ink">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar lapangan
        </a>

        <section class="panel mt-4 p-6">
            <form action="{{ route('admin.lapangan.update', $lapangan) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.lapangan._form')

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-hairline pt-4">
                    <a href="{{ route('admin.lapangan.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary">Perbarui lapangan</button>
                </div>
            </form>
        </section>
    </div>
@endsection
