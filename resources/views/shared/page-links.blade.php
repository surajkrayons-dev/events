@if ($items->hasPages())
    <nav class="pagination" aria-label="Page navigation">
        @if ($items->previousPageUrl())
            <a class="button secondary compact" href="{{ $items->previousPageUrl() }}">Previous</a>
        @endif
        <span class="muted">Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())
            <a class="button secondary compact" href="{{ $items->nextPageUrl() }}">Next</a>
        @endif
    </nav>
@endif
