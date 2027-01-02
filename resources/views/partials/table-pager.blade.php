<div data-tk-pager-footer
     x-show="totalRows > 0"
     class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3.5 sm:px-6 sm:py-4 text-xs text-slate-600">
    <p>
        Menampilkan <strong class="text-slate-900" x-text="totalRows === 0 ? '0' : ((startIndex() + 1) + '–' + endIndex())"></strong>
        dari <strong class="text-slate-900" x-text="totalRows"></strong> data
    </p>

    <div class="flex flex-wrap items-center gap-1.5">
        <button type="button"
                @click="goToPage(page - 1)"
                :disabled="page <= 1"
                title="Halaman Sebelumnya"
                :class="page <= 1 ? 'cursor-not-allowed bg-slate-50 text-slate-400' : 'bg-white text-slate-700 hover:bg-slate-50'"
                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        <template x-for="p in totalPages()" :key="p">
            <button type="button"
                    @click="goToPage(p)"
                    x-text="p"
                    :class="p === page ? 'border-blue-500 bg-blue-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border text-xs font-semibold transition">
            </button>
        </template>

        <button type="button"
                @click="goToPage(page + 1)"
                :disabled="page >= totalPages()"
                title="Halaman Berikutnya"
                :class="page >= totalPages() ? 'cursor-not-allowed bg-slate-50 text-slate-400' : 'bg-white text-slate-700 hover:bg-slate-50'"
                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
        </button>
    </div>
</div>
