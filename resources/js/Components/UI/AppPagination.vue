<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: {
        type: Object,
        required: true, // Laravel paginator object with links, from, to, total, last_page
    },
});

function formatLabel(label) {
    if (!label) return '';
    return label
        .replace('&laquo; Previous', '← Sebelumnya')
        .replace('Next &raquo;', 'Berikutnya →')
        .replace('&laquo;', '←')
        .replace('&raquo;', '→');
}
</script>

<template>
    <div
        v-if="paginator && paginator.last_page > 1"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3.5 sm:flex-row"
    >
        <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ paginator.from || 0 }}</span>
            –
            <span class="font-semibold text-slate-700">{{ paginator.to || 0 }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ paginator.total || 0 }}</span>
            data
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            <template v-for="(link, idx) in paginator.links" :key="idx">
                <span
                    v-if="!link.url"
                    class="rounded-lg px-3 py-1.5 text-xs text-slate-400"
                >
                    {{ formatLabel(link.label) }}
                </span>

                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                    :class="
                        link.active
                            ? 'bg-forest-800 text-white'
                            : 'text-slate-600 hover:bg-slate-100'
                    "
                >
                    {{ formatLabel(link.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>
