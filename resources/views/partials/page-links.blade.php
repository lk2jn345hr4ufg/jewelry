{{-- Plain links to every page of a listing, so crawlers and no-JS visitors reach all of it.
     $url = first page, $page = current page, $pages = number of pages --}}
@if($pages > 1)
    @php
        $shown = array_values(array_filter(range(1, $pages), fn ($n) => $n === 1 || $n === $pages || abs($n - $page) <= 2));
    @endphp
    <nav aria-label="Pages" class="mt-6 flex flex-wrap justify-center items-center gap-2 text-sm">
        @foreach($shown as $i => $n)
            @if($i > 0 && $n - $shown[$i - 1] > 1)
                <span class="text-[color:var(--stone)]">…</span>
            @endif
            @if($n === $page)
                <span aria-current="page" class="px-3 py-1.5 border border-[color:var(--gold)] text-[color:var(--gold)]">{{ $n }}</span>
            @else
                <a href="{{ $n === 1 ? $url : $url . '?page=' . $n }}" class="btn-ghost px-3 py-1.5">{{ $n }}</a>
            @endif
        @endforeach
    </nav>
@endif
