<div id="tk-toast-stack" class="space-y-3">
    @if (session('success'))
        <div data-tk-toast x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 100)"
             class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="font-medium leading-relaxed">{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div data-tk-toast x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 100)"
             class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="font-medium leading-relaxed">{{ session('error') }}</p>
        </div>
    @endif

    @if (session('info'))
        <div data-tk-toast x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 100)"
             class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3.5 text-sm text-blue-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="font-medium leading-relaxed">{{ session('info') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div data-tk-toast x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 100)"
             class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <p class="font-semibold">Mohon periksa kembali isian Anda:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>

<script>
    (function () {
        var container = document.getElementById('tk-toast-stack');
        if (!container) return;
        setTimeout(function () {
            container.querySelectorAll('[data-tk-toast]').forEach(function (el) {
                el.style.display = 'none';
            });
            container.style.display = 'none';
        }, 100);
    })();
</script>
