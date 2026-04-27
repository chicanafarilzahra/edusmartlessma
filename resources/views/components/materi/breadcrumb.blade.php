@props(['items' => []])

<nav class="text-sm text-slate-500" aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-2">
        @foreach ($items as $index => $item)
            @if ($index > 0)
                <span class="text-slate-300">/</span>
            @endif
            @if (!empty($item['url']))
                <a href="{{ $item['url'] }}" class="hover:text-slate-700 transition">
                    {{ $item['label'] }}
                </a>
            @else
                <span class="text-slate-700 font-semibold">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </ol>
</nav>
