@props(['instructions' => null])

@php
    // Instruksi disimpan admin sebagai teks biasa: judul, daftar bernomor,
    // judul bagian ("Penting:"), dan butir "- ". Di sini dipecah menjadi blok
    // agar tampil sebagai list vertikal, bukan paragraf/Markdown mentah.
    $lines = collect(preg_split('/\R/', (string) $instructions))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();

    $title = null;
    $blocks = [];

    foreach ($lines as $line) {
        if (preg_match('/^\d+[.)]\s+(.*)$/u', $line, $match)) {
            if (empty($blocks) || $blocks[array_key_last($blocks)]['type'] !== 'ol') {
                $blocks[] = ['type' => 'ol', 'items' => []];
            }
            $blocks[array_key_last($blocks)]['items'][] = $match[1];

            continue;
        }

        if (preg_match('/^[-•*]\s+(.*)$/u', $line, $match)) {
            if (empty($blocks) || $blocks[array_key_last($blocks)]['type'] !== 'ul') {
                $blocks[] = ['type' => 'ul', 'items' => []];
            }
            $blocks[array_key_last($blocks)]['items'][] = $match[1];

            continue;
        }

        $clean = trim($line, "* \t");

        if (str_ends_with($clean, ':')) {
            $blocks[] = ['type' => 'heading', 'text' => rtrim($clean, ':')];

            continue;
        }

        if ($title === null) {
            $title = $clean;

            continue;
        }

        $blocks[] = ['type' => 'p', 'text' => $clean];
    }
@endphp

@if ($title || $blocks)
    <div {{ $attributes->merge(['class' => 'space-y-2 text-sm leading-relaxed text-slate-600']) }}>
        @if ($title)
            <p class="font-extrabold text-merso-navy">{{ $title }}</p>
        @endif

        @foreach ($blocks as $block)
            @if ($block['type'] === 'ol')
                <ol class="list-decimal space-y-1.5 ps-5">
                    @foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach
                </ol>
            @elseif ($block['type'] === 'ul')
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            @elseif ($block['type'] === 'heading')
                <p class="pt-2 font-extrabold text-merso-navy">{{ $block['text'] }}</p>
            @else
                <p>{{ $block['text'] }}</p>
            @endif
        @endforeach
    </div>
@endif
