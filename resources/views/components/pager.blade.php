@props(['paginator'])
@if($paginator->hasPages())
<nav class="pagination" aria-label="تصفح الصفحات">
    @if($paginator->onFirstPage())<span class="disabled">السابق</span>@else<a href="{{ $paginator->previousPageUrl() }}">السابق</a>@endif
    <span class="current">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">التالي</a>@else<span class="disabled">التالي</span>@endif
</nav>
@endif
