@props(['name' => 'book', 'class' => 'h-8 w-8'])

@php
    $icons = [
        'calculator' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m-6 4h6m-6 4h6M5 5h14v14H5z"/>',
        'atom' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 12m-1 0a1 1 0 102 0a1 1 0 10-2 0M3.5 8c3 4 7.5 6.5 8.5 6.5S18.5 12 20.5 8M3.5 16c3-4 7.5-6.5 8.5-6.5S18.5 12 20.5 16"/>',
        'flask' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10 2h4M10 2v6l-4 8a4 4 0 003.6 6h4.8a4 4 0 003.6-6l-4-8V2"/>',
        'dna' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 3c0 5 12 5 12 10s-12 5-12 10M18 3c0 5-12 5-12 10s12 5 12 10M8 7h8M8 17h8"/>',
        'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h10a2 2 0 012 2v12a1 1 0 01-1 1H6a2 2 0 00-2 2V6z"/>',
        'globe' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 100 18 9 9 0 000-18zm0 0c2.5 2.5 4 6 4 9s-1.5 6.5-4 9m0-18c-2.5 2.5-4 6-4 9s1.5 6.5 4 9M3 12h18"/>',
        'presentation' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v10H4zM12 14v6m0 0l-3 3m3-3l3 3"/>',
        'notes' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 6h8M8 10h8M8 14h5M6 4h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2z"/>',
        'video' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h12a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2zM16 10l4-2v8l-4-2"/>',
    ];
@endphp

<svg class="{{ $class }}" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
    {!! $icons[$name] ?? $icons['book'] !!}
</svg>
