@if($p->hasPages() || $p->total())
<div class="pager">
  <span>Showing {{ $p->firstItem() ?? 0 }}–{{ $p->lastItem() ?? 0 }} of {{ number_format($p->total()) }}</span>
  <span>
    @if($p->onFirstPage())<span class="btn ghost sm" style="opacity:.4">← Prev</span>@else<a class="btn ghost sm" href="{{ $p->previousPageUrl() }}">← Prev</a>@endif
    <span style="margin:0 8px">Page {{ $p->currentPage() }} / {{ $p->lastPage() }}</span>
    @if($p->hasMorePages())<a class="btn ghost sm" href="{{ $p->nextPageUrl() }}">Next →</a>@else<span class="btn ghost sm" style="opacity:.4">Next →</span>@endif
  </span>
</div>
@endif
