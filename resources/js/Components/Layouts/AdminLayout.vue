<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import ToastNotification from '@/Components/UI/ToastNotification.vue';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
    subtitle: {
        type: String,
        default: '',
    },
});

const page = usePage();
const mobileMenuOpen = ref(false);
const showLogoutConfirm = ref(false);
const loggingOut = ref(false);

const adminUser = computed(() => page.props.auth?.user);
const barbershop = computed(() => page.props.barbershopGlobal);
const shopName = computed(() => barbershop.value?.shop_name || 'BarberQueue');

const currentUrl = computed(() => page.url || '');

const navItems = [
    {
        label: 'Dashboard',
        href: '/admin/dashboard',
        match: '/admin/dashboard',
        icon: 'dashboard',
    },
    {
        label: 'Antrean',
        href: '/admin/queues',
        match: '/admin/queues',
        icon: 'queues',
    },
    {
        label: 'Layar Monitor',
        href: '/admin/monitor',
        match: '/admin/monitor',
        icon: 'monitor',
    },
    {
        label: 'Pelanggan',
        href: '/admin/customers',
        match: '/admin/customers',
        icon: 'customers',
    },
    {
        label: 'Riwayat',
        href: '/admin/history',
        match: '/admin/history',
        icon: 'history',
    },
    {
        label: 'Pengaturan',
        href: '/admin/settings',
        match: '/admin/settings',
        icon: 'settings',
    },
    {
        label: 'QR Code',
        href: '/admin/qrcode',
        match: '/admin/qrcode',
        icon: 'qrcode',
    },
];

function isActive(item) {
    return currentUrl.value.startsWith(item.match);
}

function handleLogout() {
    loggingOut.value = true;
    router.post('/logout', {}, {
        onFinish: () => {
            loggingOut.value = false;
            showLogoutConfirm.value = false;
        },
    });
}

const adminInitials = computed(() => {
    const name = adminUser.value?.name || 'Admin';
    return name
        .split(' ')
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
});
</script>

<template>
    <div class="min-h-screen bg-offwhite text-slate-800 flex">
        <ToastNotification />

        <!-- Mobile Backdrop -->
        <Transition
            enter-active-class="transition-opacity ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileMenuOpen"
                class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden no-print"
                @click="mobileMenuOpen = false"
            />
        </Transition>

        <!-- Sidebar (Desktop fixed + Mobile slide-over) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-forest-800 text-white transition-transform duration-200 ease-out lg:static lg:translate-x-0 no-print"
            :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
                <Link href="/admin/dashboard" class="focus:outline-none">
                    <BrandLogo :name="shopName" light size="sm" />
                </Link>

                <button
                    type="button"
                    class="rounded-lg p-1.5 text-white/70 hover:bg-white/10 hover:text-white lg:hidden"
                    aria-label="Tutup navigasi"
                    @click="mobileMenuOpen = false"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Menu Admin">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-colors"
                    :class="
                        isActive(item)
                            ? 'bg-forest-700 text-white shadow-xs'
                            : 'text-emerald-100/80 hover:bg-white/8 hover:text-white'
                    "
                    @click="mobileMenuOpen = false"
                >
                    <!-- Icons -->
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <template v-if="item.icon === 'dashboard'">
                            <rect x="3" y="3" width="7" height="9" rx="1.5" />
                            <rect x="14" y="3" width="7" height="5" rx="1.5" />
                            <rect x="14" y="12" width="7" height="9" rx="1.5" />
                            <rect x="3" y="16" width="7" height="5" rx="1.5" />
                        </template>
                        <template v-else-if="item.icon === 'queues'">
                            <line x1="8" y1="6" x2="21" y2="6" />
                            <line x1="8" y1="12" x2="21" y2="12" />
                            <line x1="8" y1="18" x2="21" y2="18" />
                            <line x1="3" y1="6" x2="3.01" y2="6" />
                            <line x1="3" y1="12" x2="3.01" y2="12" />
                            <line x1="3" y1="18" x2="3.01" y2="18" />
                        </template>
                        <template v-else-if="item.icon === 'monitor'">
                            <rect x="2" y="3" width="20" height="14" rx="2" />
                            <line x1="8" y1="21" x2="16" y2="21" />
                            <line x1="12" y1="17" x2="12" y2="21" />
                        </template>
                        <template v-else-if="item.icon === 'customers'">
                            <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 00-3-3.87" />
                            <path d="M16 3.13a4 4 0 010 7.75" />
                        </template>
                        <template v-else-if="item.icon === 'history'">
                            <circle cx="12" cy="12" r="9" />
                            <polyline points="12 7 12 12 15 15" />
                        </template>
                        <template v-else-if="item.icon === 'settings'">
                            <circle cx="12" cy="12" r="3" />
                            <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" />
                        </template>
                        <template v-else-if="item.icon === 'qrcode'">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 19h2M19 14v2" />
                        </template>
                    </svg>

                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <!-- Admin Account & Logout Footer -->
            <div class="border-t border-white/10 p-3.5">
                <div v-if="adminUser" class="mb-2.5 flex items-center gap-3 rounded-xl bg-white/6 px-3 py-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/25 text-xs font-bold text-emerald-200">
                        {{ adminInitials }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-white">
                            {{ adminUser.name }}
                        </p>
                        <p class="truncate text-[11px] text-emerald-100/70">
                            {{ adminUser.email }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium text-emerald-100/85 transition-colors hover:bg-white/10 hover:text-white"
                    @click="showLogoutConfirm = true"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    <span>Logout</span>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Header -->
            <header class="sticky top-0 z-30 flex min-h-16 items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 px-4 py-3 backdrop-blur-xs sm:px-6 lg:px-8 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = true"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <line x1="3" y1="12" x2="21" y2="12" />
                            <line x1="3" y1="18" x2="21" y2="18" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">
                            {{ title }}
                        </h1>
                        <p v-if="subtitle" class="truncate text-xs text-slate-500">
                            {{ subtitle }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <slot name="header-actions" />

                    <StatusBadge
                        v-if="barbershop"
                        :status="barbershop.is_open ? 'open' : 'closed'"
                        size="sm"
                    />
                </div>
            </header>

            <!-- Page Body -->
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Logout Confirmation Dialog -->
        <ConfirmDialog
            :show="showLogoutConfirm"
            title="Konfirmasi Logout"
            message="Apakah Anda yakin ingin keluar dari sesi dashboard admin?"
            confirm-label="Ya, Logout"
            cancel-label="Batal"
            variant="danger"
            :loading="loggingOut"
            @cancel="showLogoutConfirm = false"
            @confirm="handleLogout"
        />
    </div>
</template>
