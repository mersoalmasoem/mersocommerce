@extends('layouts.admin')

@section('title', 'Tambah Metode Pembayaran — Admin MERSO')
@section('page-title', 'Tambah Metode Pembayaran')

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Tambah Metode Pembayaran</h1>
        <p class="mt-1 text-sm text-slate-500">Metode yang belum lengkap konfigurasinya hanya dapat disimpan dalam keadaan nonaktif.</p>

        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.payment-methods.store') }}" enctype="multipart/form-data" class="mt-7 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8">
            @csrf
            @include('admin.payment-methods._form', ['paymentMethod' => $paymentMethod, 'types' => $types])
            <div class="mt-7 flex flex-wrap gap-3">
                <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Simpan Metode</button>
                <a href="{{ route('admin.payment-methods.index') }}" class="inline-flex items-center rounded-full border border-sky-200/70 px-6 py-3 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Batal</a>
            </div>
        </form>
    </div>
@endsection
