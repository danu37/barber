<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    setting: {
        type: Object,
        required: true,
    },
    registrationUrl: {
        type: String,
        required: true,
    },
    qrSvg: {
        type: String,
        default: '',
    },
});

const toast = useToast();
const showRegenerateConfirm = ref(false);
const regenerating = ref(false);
const downloadingPng = ref(false);

async function copyUrl() {
    try {
        await navigator.clipboard.writeText(props.registrationUrl);
        toast.success('Tautan pendaftaran berhasil disalin.');
    } catch {
        toast.error('Gagal menyalin tautan secara otomatis.');
    }
}

function downloadSvg() {
    window.location.href = '/admin/qrcode/download';
}

function downloadPng() {
    if (!props.qrSvg) return;
    downloadingPng.value = true;

    try {
        const svgBlob = new Blob([props.qrSvg], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(svgBlob);
        const img = new Image();

        img.onload = () => {
            const size = 1024;
            const padding = 80;
            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, size, size);
            ctx.drawImage(img, padding, padding, size - padding * 2, size - padding * 2);
            URL.revokeObjectURL(url);

            const slug = (props.setting?.shop_name || 'barberqueue')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-');

            const link = document.createElement('a');
            link.download = `qrcode-${slug}.png`;
            link.href = canvas.toDataURL('image/png');
            link.click();
            downloadingPng.value = false;
            toast.success('File QR Code PNG berhasil diunduh.');
        };

        img.onerror = () => {
            URL.revokeObjectURL(url);
            downloadingPng.value = false;
            toast.error('Gagal mengonversi QR Code ke PNG.');
        };

        img.src = url;
    } catch {
        downloadingPng.value = false;
        toast.error('Gagal mengunduh QR Code PNG.');
    }
}

function printQrPoster() {
    window.print();
}

function regenerateToken() {
    regenerating.value = true;
    router.post('/admin/qrcode/regenerate', {}, {
        preserveScroll: true,
        onFinish: () => {
            regenerating.value = false;
            showRegenerateConfirm.value = false;
        },
    });
}
</script>

<template>
    <Head title="Manajemen QR Code" />

    <AdminLayout
        title="Manajemen QR Code"
        subtitle="Tampilkan, unduh, cetak, atau perbarui QR Code pendaftaran khusus barbershop"
    >
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Printable QR Standee Card matching Screen 1 of BarberQueue Mockup -->
            <div class="lg:col-span-7">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
                    <div class="grid gap-6 sm:grid-cols-12 sm:items-center">
                        <div class="sm:col-span-6 space-y-4">
                            <BrandLogo :name="setting?.shop_name || 'BarberQueue'" size="md" />

                            <div>
                                <h2 class="text-xl font-extrabold leading-snug text-slate-900">
                                    Antre Potong Rambut Jadi Lebih Mudah
                                </h2>
                                <p class="mt-1 text-xs text-slate-500">
                                    Tanpa aplikasi tambahan &bull; Tanpa buat akun
                                </p>
                            </div>

                            <ol class="space-y-2.5 text-xs font-semibold text-slate-700">
                                <li class="flex items-center gap-2.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-forest-50 text-forest-800 font-bold">1</span>
                                    <span>Scan QR Code</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-forest-50 text-forest-800 font-bold">2</span>
                                    <span>Isi Nama &amp; WhatsApp</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800 font-bold">3</span>
                                    <span>Dapatkan Nomor Antrean</span>
                                </li>
                            </ol>
                        </div>

                        <!-- QR Vector Container -->
                        <div class="sm:col-span-6 flex flex-col items-center">
                            <div class="rounded-2xl border-2 border-slate-200/90 bg-white p-4 shadow-xs">
                                <div
                                    v-if="qrSvg"
                                    class="h-48 w-48 [&>svg]:h-full [&>svg]:w-full"
                                    v-html="qrSvg"
                                />
                                <div
                                    v-else
                                    class="flex h-48 w-48 items-center justify-center text-xs text-slate-400"
                                >
                                    QR tidak tersedia
                                </div>

                                <div class="mt-3 rounded-xl bg-forest-800 px-4 py-2 text-center text-xs font-bold text-white">
                                    Scan di Sini
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
                        Terima kasih sudah menggunakan layanan <strong class="text-slate-700">{{ setting?.shop_name }}</strong>
                    </div>
                </div>
            </div>

            <!-- Controls & Security Management -->
            <div class="lg:col-span-5 space-y-5 no-print">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900">
                        Unduh &amp; Cetak QR Code
                    </h3>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">
                            Token UUID Aktif
                        </label>
                        <p class="rounded-xl border border-slate-200 bg-offwhite px-3.5 py-2 text-xs font-mono text-slate-700 break-all">
                            {{ setting?.qr_token }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">
                            URL Pendaftaran Pelanggan
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                readonly
                                :value="registrationUrl"
                                class="block min-w-0 flex-1 rounded-xl border border-slate-200 bg-offwhite px-3 py-2 text-xs font-mono text-slate-700 focus:outline-none"
                            />
                            <AppButton variant="soft" size="sm" @click="copyUrl">
                                Salin
                            </AppButton>
                        </div>
                    </div>

                    <!-- Download SVG & PNG buttons -->
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <AppButton variant="primary" size="md" @click="downloadSvg">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" />
                                <polyline points="7 10 12 15 17 10" />
                                <line x1="12" y1="15" x2="12" y2="3" />
                            </svg>
                            <span>Unduh SVG</span>
                        </AppButton>

                        <AppButton
                            variant="outline"
                            size="md"
                            :loading="downloadingPng"
                            @click="downloadPng"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" />
                                <polyline points="7 10 12 15 17 10" />
                                <line x1="12" y1="15" x2="12" y2="3" />
                            </svg>
                            <span>Unduh PNG</span>
                        </AppButton>
                    </div>

                    <AppButton variant="soft" size="md" block @click="printQrPoster">
                        Cetak Poster QR Code
                    </AppButton>

                    <AppButton
                        :href="registrationUrl"
                        variant="ghost"
                        size="sm"
                        block
                    >
                        Buka Pratinjau Halaman Pendaftaran &rarr;
                    </AppButton>
                </div>

                <div class="rounded-2xl border border-rose-200/80 bg-white p-6 shadow-xs space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900">
                        Ganti Token QR Code
                    </h3>
                    <p class="text-xs leading-relaxed text-slate-600">
                        Mengganti token UUID akan langsung menonaktifkan QR Code lama sehingga tautan lama tidak dapat dipakai mendaftar dari luar lokasi.
                    </p>
                    <AppButton
                        variant="danger-outline"
                        size="md"
                        block
                        @click="showRegenerateConfirm = true"
                    >
                        Ganti Token QR Code Sekarang
                    </AppButton>
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="showRegenerateConfirm"
            title="Ganti Token QR Code?"
            message="QR Code lama yang sudah diunduh atau dicetak akan langsung tidak berlaku. Pastikan Anda mengunduh dan mencetak ulang QR Code yang baru."
            confirm-label="Ya, Ganti Token"
            variant="danger"
            :loading="regenerating"
            @cancel="showRegenerateConfirm = false"
            @confirm="regenerateToken"
        />
    </AdminLayout>
</template>
