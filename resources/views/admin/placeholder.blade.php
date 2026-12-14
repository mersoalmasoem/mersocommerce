@extends('layouts.admin')

@section('title', $title.' — Admin MERSO')
@section('page-title', $title)

@section('content')
    <div class="mx-auto max-w-2xl rounded-[28px] border border-dashed border-merso-primary/40 bg-white p-8 text-center shadow-[0_8px_30px_rgba(48,52,137,0.07)] sm:p-12">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-merso-light text-2xl font-extrabold text-merso-primary">M</span>
        <h1 class="mt-6 text-2xl font-extrabold text-merso-navy">{{ $title }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $description }}</p>
        <p class="mt-4 rounded-2xl bg-merso-light/70 px-5 py-4 text-sm leading-relaxed text-merso-navy">{{ $nextStep }}</p>
        <a href="{{ route('admin.dashboard') }}" class="mt-7 inline-flex rounded-full bg-merso-primary px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
            Kembali ke Dashboard
        </a>
    </div>
@endsection
