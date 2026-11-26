@extends('layouts.admin')

@section('eyebrow', 'Data master · Promo')
@section('title', 'Ubah Promo: ' . $promo->kode_promo)

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('admin.promo.index') }}" class="btn-link !text-ink-secondary hover:!text-ink">
            <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar promo
        </a>

        <section class="panel mt-4 p-6">
            <form action="{{ route('admin.promo.update', $promo) }}" method="POST">
                @csrf
                @method('PUT')
                @include('admin.promo._form')

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-hairline pt-4">
                    <a href="{{ route('admin.promo.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary">Perbarui promo</button>
                </div>
            </form>
        </section>
    </div>
@endsection
