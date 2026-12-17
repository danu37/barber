<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import {
    announceQueueCall,
    announceTestVoice,
    unlockAudioAndSpeech,
} from '@/utils/voiceAnnouncer';

const props = defineProps({
    monitor: {
        type: Object,
        required: true,
    },
    barbershop: {
        type: Object,
        default: null,
    },
});

const liveData = ref({ ...props.monitor });
const nowClock = ref(new Date());
const isFullscreen = ref(false);
const soundEnabled = ref(false);
const pollError = ref(false);

let pollTimer = null;
let clockTimer = null;

// Track called queue ID -> last called_timestamp so both initial call AND recall trigger voice!
const knownCalledTimestamps = new Map(
    (props.monitor?.called_queues || []).map((q) => [q.id, q.called_timestamp || 0])
);

const shopName = computed(() => props.barbershop?.shop_name || 'KuproyCut');

const formattedClock = computed(() => {
    return nowClock.value.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
});

const formattedDate = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(nowClock.value);
});

function enableVoice() {
    unlockAudioAndSpeech();
    soundEnabled.value = true;
    announceTestVoice(shopName.value);
}

function toggleSound() {
    if (!soundEnabled.value) {
        enableVoice();
    } else {
        soundEnabled.value = false;
        if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    }
}

function testCurrentVoice() {
    unlockAudioAndSpeech();
    if (liveData.value.called_queues?.length > 0) {
        const latest = liveData.value.called_queues[0];
        announceQueueCall(latest.queue_number, latest.customer_name);
    } else {
        announceTestVoice(shopName.value);
    }
}

async function toggleFullscreen() {
    if (typeof document === 'undefined') return;
    try {
        if (!document.fullscreenElement) {
            await document.documentElement.requestFullscreen();
        } else {
            await document.exitFullscreen();
        }
    } catch {
        // Ignore if browser blocks fullscreen
    }
}

function syncFullscreenState() {
    if (typeof document !== 'undefined') {
        isFullscreen.value = Boolean(document.fullscreenElement);
    }
}

async function fetchMonitorData() {
    try {
        const { data } = await axios.get('/admin/monitor/data');
        const incomingCalled = data.called_queues || [];

        const newlyTriggeredCalls = [];
        const nextMap = new Map();

        incomingCalled.forEach((q) => {
            const ts = q.called_timestamp || 0;
            const prevTs = knownCalledTimestamps.get(q.id);
            nextMap.set(q.id, ts);

            if (prevTs === undefined || ts > prevTs) {
                newlyTriggeredCalls.push(q);
            }
        });

        knownCalledTimestamps.clear();
        nextMap.forEach((val, key) => knownCalledTimestamps.set(key, val));

        liveData.value = data;
        pollError.value = false;

        if (soundEnabled.value && newlyTriggeredCalls.length > 0) {
            newlyTriggeredCalls.forEach((calledQueue) => {
                announceQueueCall(calledQueue.queue_number, calledQueue.customer_name);
            });
        }
    } catch {
        pollError.value = true;
    }
}

onMounted(() => {
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.getVoices();
        window.speechSynthesis.onvoiceschanged = () => {
            window.speechSynthesis.getVoices();
        };
    }

    clockTimer = setInterval(() => {
        nowClock.value = new Date();
    }, 1000);

    pollTimer = setInterval(() => {
        fetchMonitorData();
    }, 4000);

    document.addEventListener('fullscreenchange', syncFullscreenState);
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
    if (pollTimer) clearInterval(pollTimer);
    document.removeEventListener('fullscreenchange', syncFullscreenState);
});
</script>

<template>
    <Head :title="`Layar Monitor Antrean — ${shopName}`" />

    <div class="min-h-screen bg-offwhite text-slate-800 flex flex-col justify-between p-4 sm:p-6 lg:p-8">
        <!-- 1-Click Voice Activation Prompt (Required once by browser audio autoplay policy) -->
        <button
            v-if="!soundEnabled"
            type="button"
            class="mb-4 flex w-full items-center justify-center gap-2.5 rounded-2xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-bold text-emerald-900 shadow-2xs transition-colors hover:bg-emerald-100"
            @click="enableVoice"
        >
            <svg class="h-5 w-5 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 5L6 9H2v6h4l5 4V5z" />
                <path d="M15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14" />
            </svg>
            <span>Klik di sini sekali untuk mengaktifkan Suara Panggilan Antrean Otomatis (Bahasa Indonesia)</span>
        </button>

        <!-- Top Monitor Header -->
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-xs">
            <div class="flex items-center gap-3.5">
                <BrandLogo :name="shopName" size="md" />
                <StatusBadge
                    v-if="barbershop"
                    :status="barbershop.is_open ? 'open' : 'closed'"
                    size="sm"
                />
                <span v-if="barbershop?.address" class="hidden xl:inline text-xs text-slate-400">
                    &bull; {{ barbershop.address }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Live Date & Digital Clock -->
                <div class="text-right pr-2">
                    <p class="text-xs font-medium text-slate-500">{{ formattedDate }}</p>
                    <p class="text-lg font-extrabold tracking-tight text-slate-900 tabular-nums">
                        {{ formattedClock }} WIB
                    </p>
                </div>

                <!-- Sound Chime & Indonesian Voice Toggle -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                    :class="
                        soundEnabled
                            ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                            : 'border-slate-200 bg-offwhite text-slate-600 hover:bg-slate-100'
                    "
                    @click="toggleSound"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 5L6 9H2v6h4l5 4V5z" />
                        <path v-if="soundEnabled" d="M15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14" />
                        <line v-else x1="23" y1="9" x2="17" y2="15" />
                    </svg>
                    <span>{{ soundEnabled ? 'Suara Aktif' : 'Suara Mati' }}</span>
                </button>

                <!-- Test Voice Button -->
                <button
                    v-if="soundEnabled && !isFullscreen"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-offwhite px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    @click="testCurrentVoice"
                >
                    <span>Tes Suara</span>
                </button>

                <!-- Fullscreen Toggle -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-offwhite px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100"
                    @click="toggleFullscreen"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <template v-if="!isFullscreen">
                            <polyline points="15 3 21 3 21 9" />
                            <polyline points="9 21 3 21 3 15" />
                            <line x1="21" y1="3" x2="14" y2="10" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </template>
                        <template v-else>
                            <polyline points="4 14 10 14 10 20" />
                            <polyline points="20 10 14 10 14 4" />
                            <line x1="14" y1="10" x2="21" y2="3" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </template>
                    </svg>
                    <span>{{ isFullscreen ? 'Keluar Penuh' : 'Layar Penuh' }}</span>
                </button>

                <!-- Back to Admin Dashboard (hidden while in fullscreen mode) -->
                <Link
                    v-if="!isFullscreen"
                    href="/admin/dashboard"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-forest-800 px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-forest-900"
                >
                    <span>&larr; Dashboard</span>
                </Link>
            </div>
        </header>

        <!-- Main Monitor Split Grid -->
        <main class="my-5 flex-1 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Currently Serving Hero + Called Alert -->
            <section class="lg:col-span-5 flex flex-col justify-between gap-5">
                <!-- HERO: NOMOR SEDANG DILAYANI -->
                <div class="flex-1 flex flex-col items-center justify-center rounded-3xl bg-forest-800 px-6 py-10 text-center text-white shadow-sm">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/12 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-emerald-200">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400" />
                        <span>Sedang Dilayani</span>
                    </span>

                    <div class="my-6">
                        <p class="text-7xl font-black tracking-wider sm:text-8xl xl:text-9xl">
                            {{ liveData.current_serving ? liveData.current_serving.queue_number : '—' }}
                        </p>
                    </div>

                    <p class="text-xl font-bold text-white sm:text-2xl">
                        {{
                            liveData.current_serving
                                ? liveData.current_serving.customer_name
                                : 'Kursi Cukur Siap Melayani'
                        }}
                    </p>
                    <p
                        v-if="liveData.current_serving?.started_time"
                        class="mt-1.5 text-xs font-medium text-emerald-200/80"
                    >
                        Mulai dilayani pukul {{ liveData.current_serving.started_time }} WIB
                    </p>
                </div>

                <!-- PANGGILAN AKTIF (SEDANG DIPANGGIL) -->
                <div
                    v-if="liveData.called_queues && liveData.called_queues.length > 0"
                    class="rounded-3xl border-2 border-blue-300 bg-blue-50 p-5 shadow-xs"
                >
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-blue-800">
                            <span class="h-2.5 w-2.5 animate-ping rounded-full bg-blue-600" />
                            <span>Panggilan Antrean — Silakan Menuju Kursi</span>
                        </span>
                    </div>

                    <div class="mt-3 space-y-2.5">
                        <div
                            v-for="called in liveData.called_queues"
                            :key="called.id"
                            class="flex items-center justify-between rounded-2xl bg-white px-5 py-3.5 shadow-2xs"
                        >
                            <span class="text-3xl font-black tracking-wide text-blue-800 sm:text-4xl">
                                {{ called.queue_number }}
                            </span>
                            <span class="truncate pl-4 text-base font-bold text-slate-900 sm:text-lg">
                                {{ called.customer_name }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Right Column: Queue List Board -->
            <section class="lg:col-span-7 flex flex-col rounded-3xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                <!-- Board Header & Counters -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">
                            Daftar Antrean Berikutnya
                        </h2>
                        <p class="text-xs text-slate-500">
                            Urutan pelanggan yang sedang dipanggil dan menunggu giliran hari ini
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 text-xs font-bold">
                        <span class="rounded-xl bg-emerald-50 px-3.5 py-2 text-emerald-800">
                            Menunggu: {{ liveData.summary?.waiting ?? 0 }}
                        </span>
                        <span class="rounded-xl bg-slate-100 px-3.5 py-2 text-slate-700">
                            Selesai: {{ liveData.summary?.completed ?? 0 }}
                        </span>
                    </div>
                </div>

                <!-- Empty Queue Board -->
                <div
                    v-if="!liveData.board_queues || liveData.board_queues.length === 0"
                    class="flex-1 flex flex-col items-center justify-center px-6 py-16 text-center"
                >
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-forest-50 text-forest-800">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <line x1="7" y1="9" x2="17" y2="9" />
                            <line x1="7" y1="13" x2="13" y2="13" />
                        </svg>
                    </div>
                    <p class="mt-4 text-base font-bold text-slate-800">
                        Belum Ada Antrean Menunggu
                    </p>
                    <p class="mt-1 max-w-sm text-xs text-slate-500">
                        Pelanggan yang baru mendaftar melalui QR Code akan otomatis tampil pada layar monitor ini.
                    </p>
                </div>

                <!-- Waiting & Called Queue Rows -->
                <div v-else class="flex-1 divide-y divide-slate-100 overflow-y-auto">
                    <div
                        v-for="(item, index) in liveData.board_queues.slice(0, 10)"
                        :key="item.id"
                        class="flex items-center justify-between gap-4 px-6 py-4 transition-colors"
                        :class="item.status === 'called' ? 'bg-blue-50/60' : ''"
                    >
                        <div class="flex items-center gap-4 min-w-0">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold"
                                :class="
                                    item.status === 'called'
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-slate-100 text-slate-600'
                                "
                            >
                                {{ index + 1 }}
                            </span>

                            <span class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                                {{ item.queue_number }}
                            </span>

                            <div class="min-w-0 pl-1">
                                <p class="truncate text-base font-bold text-slate-800 sm:text-lg">
                                    {{ item.customer_name }}
                                </p>
                                <p v-if="item.time" class="text-xs text-slate-400">
                                    {{ item.status === 'called' ? `Dipanggil ${item.time}` : `Terdaftar ${item.time}` }} WIB
                                </p>
                            </div>
                        </div>

                        <StatusBadge :status="item.status" size="md" show-icon />
                    </div>

                    <div
                        v-if="liveData.board_queues.length > 10"
                        class="bg-offwhite px-6 py-3 text-center text-xs font-semibold text-slate-600"
                    >
                        + {{ liveData.board_queues.length - 10 }} antrean menunggu lainnya
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer Status Bar -->
        <footer class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 px-1">
            <span>
                Layar Monitor Antrean Otomatis &bull; Pembaruan setiap 4 detik (terakhir: {{ liveData.last_updated }})
            </span>
            <span v-if="pollError" class="font-semibold text-amber-600">
                Sedang menyambungkan ulang ke server...
            </span>
            <span v-else-if="barbershop">
                Jam Operasional {{ barbershop.opening_time }} – {{ barbershop.closing_time }} WIB
            </span>
        </footer>
    </div>
</template>
