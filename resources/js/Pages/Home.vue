<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';

const props = defineProps({
    barbershop: {
        type: Object,
        default: null,
    },
    statistics: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const shopName = computed(() => props.barbershop?.shop_name || 'KuproyCut');
</script>

<template>
    <Head title="Sistem Antrean Barbershop QR Code" />

    <div class="min-h-screen bg-offwhite text-slate-800 flex flex-col">
        <!-- Header -->
        <header class="border-b border-slate-200/70 bg-white/90 backdrop-blur-xs">
            <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
                <BrandLogo :name="shopName" size="sm" />

                <div class="flex items-center gap-3">
                    <StatusBadge
                        v-if="barbershop"
                        :status="barbershop.is_open ? 'open' : 'closed'"
                        size="sm"
                    />
                    <AppButton
                        :href="isAuthenticated ? '/admin/dashboard' : '/login'"
                        variant="outline"
                        size="sm"
                    >
                        {{ isAuthenticated ? 'Dashboard Admin' : 'Login Admin' }}
                    </AppButton>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 flex items-center py-10 px-4 sm:px-6">
            <div class="mx-auto w-full max-w-5xl">
                <div class="grid gap-8 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-10 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-7 space-y-6">
                        <div class="inline-flex items-center gap-2 rounded-full bg-forest-50 px-3.5 py-1.5 text-xs font-semibold text-forest-800">
                            <span class="h-2 w-2 rounded-full bg-emerald-500" />
                            <span>Antrean Digital Tanpa Instal Aplikasi</span>
                        </div>

                        <div>
                            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl leading-tight">
                                Antre Potong Rambut Jadi Lebih Mudah
                            </h1>
                            <p class="mt-3 text-sm sm:text-base leading-relaxed text-slate-600">
                                Datang langsung ke <span class="font-semibold text-slate-800">{{ shopName }}</span>,
                                pindai QR Code yang tersedia di lokasi barbershop, dan pantau giliran Anda secara langsung dari ponsel tanpa perlu membuat akun.
                            </p>
                        </div>

                        <!-- 3 Steps -->
                        <div class="space-y-3.5 pt-1">
                            <div class="flex items-center gap-3.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-forest-800 text-white">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="5" y="2" width="14" height="20" rx="2" />
                                        <line x1="12" y1="18" x2="12.01" y2="18" />
                                    </svg>
                                </span>
                                <span class="text-sm font-semibold text-slate-800">1. Scan QR Code fisik di meja kasir barbershop</span>
                            </div>

                            <div class="flex items-center gap-3.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-forest-800 text-white">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
                                        <polyline points="14 2 14 8 20 8" />
                                        <line x1="8" y1="13" x2="16" y2="13" />
                                        <line x1="8" y1="17" x2="13" y2="17" />
                                    </svg>
                                </span>
                                <span class="text-sm font-semibold text-slate-800">2. Isi Nama Lengkap &amp; Nomor WhatsApp</span>
                            </div>

                            <div class="flex items-center gap-3.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                </span>
                                <span class="text-sm font-semibold text-slate-800">3. Dapatkan Nomor Antrean &amp; Pantau Giliran</span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Shop Status Summary Card (No QR Token Exposed Publicly) -->
                    <div class="lg:col-span-5">
                        <div class="rounded-2xl border border-slate-200/90 bg-offwhite p-6 space-y-5">
                            <div class="flex items-center justify-between border-b border-slate-200/80 pb-4">
                                <div>
                                    <p class="text-xs font-medium text-slate-500">Status Operasional</p>
                                    <p class="mt-0.5 text-base font-bold text-slate-900">
                                        {{ barbershop?.shop_name || 'KuproyCut' }}
                                    </p>
                                </div>
                                <StatusBadge v-if="barbershop" :status="barbershop.is_open ? 'open' : 'closed'" />
                            </div>

                            <div v-if="statistics" class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl border border-slate-200/70 bg-white p-3.5 text-center">
                                    <p class="text-xs text-slate-500">Sedang Dilayani</p>
                                    <p class="mt-1 text-xl font-extrabold text-forest-800">
                                        {{ statistics.currently_serving_number || '—' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200/70 bg-white p-3.5 text-center">
                                    <p class="text-xs text-slate-500">Antrean Menunggu</p>
                                    <p class="mt-1 text-xl font-extrabold text-slate-900">
                                        {{ statistics.waiting ?? 0 }} orang
                                    </p>
                                </div>
                            </div>

                            <div v-if="barbershop" class="space-y-1.5 text-xs text-slate-600">
                                <p>
                                    <span class="font-semibold text-slate-700">Jam Buka:</span>
                                    {{ barbershop.opening_time }} – {{ barbershop.closing_time }} WIB
                                </p>
                                <p v-if="barbershop.address">
                                    <span class="font-semibold text-slate-700">Lokasi:</span>
                                    {{ barbershop.address }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-forest-100 bg-forest-50 p-3.5 text-xs leading-relaxed text-forest-900">
                                Pendaftaran antrean hanya dapat diakses dengan memindai
                                <span class="font-bold">QR Code resmi</span> yang terpajang di lokasi barbershop.
                            </div>

                            <div v-if="isAuthenticated" class="pt-1">
                                <AppButton href="/admin/qrcode" variant="primary" size="sm" block>
                                    Buka Poster QR Code (Khusus Admin)
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="py-5 text-center text-xs text-slate-400">
            &copy; {{ new Date().getFullYear() }} {{ shopName }} &mdash; Terima Kasih Sudah Menggunakan Layanan Kami
        </footer>
    </div>
</template>
