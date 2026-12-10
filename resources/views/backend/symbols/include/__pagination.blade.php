<div class="pagination-container mt-4 ml-4">
    Showing <span id="paginationInfo">{{ $symbols->firstItem() ?? 0 }} to {{ $symbols->lastItem() ?? 0 }} of {{ $symbols->total() }}</span> forex pairs
    <div >
        {{ $symbols->appends(request()->query())->links() }}
    </div>
</div>
