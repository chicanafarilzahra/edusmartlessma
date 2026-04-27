@props(['type' => 'ppt'])

@php
    $styles = [
        'ppt' => 'bg-amber-100 text-amber-700',
        'rangkuman' => 'bg-sky-100 text-sky-700',
        'video' => 'bg-indigo-100 text-indigo-700',
    ];
    $labels = [
        'ppt' => 'PPT',
        'rangkuman' => 'Latihan Soal',
        'video' => 'Video YouTube',
    ];
@endphp

<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $styles[$type] ?? 'bg-slate-100 text-slate-600' }}">
    {{ $labels[$type] ?? strtoupper($type) }}
</span>
