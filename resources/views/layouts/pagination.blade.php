@if ($paginator->hasPages())
    <nav class="page-links" aria-label="Phân trang">
        @if ($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Trước</a>
        @endif
        <span>Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Sau →</a>
        @endif
    </nav>
@endif
