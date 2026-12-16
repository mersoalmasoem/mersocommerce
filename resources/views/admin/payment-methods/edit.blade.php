@extends('layouts.admin')

@section('title', 'Edit Metode Pembayaran — Admin MERSO')
@section('page-title', 'Edit Metode Pembayaran')

@section('content')
    <div class="mx-auto max-w-3xl">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('admin.payment-methods.index') }}" class="transition hover:text-merso-primary">Daftar Metode Pembayaran</a>
            <span class="mx-1.5 text-slate-300">/</span>
            <span class="font-semibold text-merso-navy" aria-current="page">{{ $paymentMethod->name }}</span>
        </nav>

        <h1 class="mt-4 text-2xl font-extrabold text-merso-navy sm:text-3xl">Edit Metode Pembayaran</h1>

        @if (($paymentMethod->orders_count ?? 0) > 0)
            <div class="mt-5 rounded-2xl bg-merso-accent/60 px-5 py-3.5 text-sm font-semibold text-merso-navy" role="status">
                Metode ini sudah digunakan oleh {{ $paymentMethod->orders_count }} pesanan dan tidak dapat dihapus. Kode metode juga tidak dapat diubah; snapshot transaksi lama tidak ikut berubah.
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.payment-methods.update', $paymentMethod) }}" enctype="multipart/form-data" class="mt-7 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8">
            @csrf
            @method('PUT')
            @include('admin.payment-methods._form', ['paymentMethod' => $paymentMethod, 'types' => $types])
            <div class="mt-7 flex flex-wrap gap-3">
                <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Simpan Perubahan</button>
                <a href="{{ route('admin.payment-methods.index') }}" class="inline-flex items-center rounded-full border border-sky-200/70 px-6 py-3 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Kembali</a>
            </div>
        </form>
    </div>
@endsection
