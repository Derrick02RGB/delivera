@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-top:16px;">
        <div style="font-size:12.5px; color:var(--text-muted);">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            @if ($paginator->onFirstPage())
                <span class="btn btn-outline btn-sm" style="opacity:0.5; pointer-events:none;">← Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-outline btn-sm">← Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="btn btn-outline btn-sm" style="pointer-events:none;">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-primary btn-sm">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn-outline btn-sm">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-outline btn-sm">Berikutnya →</a>
            @else
                <span class="btn btn-outline btn-sm" style="opacity:0.5; pointer-events:none;">Berikutnya →</span>
            @endif
        </div>
    </nav>
@endif
