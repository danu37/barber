<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppButton from '@/Components/UI/AppButton.vue';

const props = defineProps({
    setting: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    shop_name: props.setting?.shop_name || '',
    phone: props.setting?.phone || '',
    address: props.setting?.address || '',
    opening_time: (props.setting?.opening_time || '09:00').slice(0, 5),
    closing_time: (props.setting?.closing_time || '21:00').slice(0, 5),
    is_open: Boolean(props.setting?.is_open ?? true),
});

function submit() {
    form.put('/admin/settings', {
        preserveScroll: true,
    });
}

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitPassword() {
    passwordForm.put('/admin/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Pengaturan Barbershop" />

    <AdminLayout
        title="Pengaturan Barbershop"
        subtitle="Atur identitas toko, jam operasional, dan status buka/tutup pendaftaran"
    >
        <div class="max-w-3xl space-y-6">
        <form
            class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8 space-y-6"
            @submit.prevent="submit"
        >
            <!-- Operational Toggle -->
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-offwhite p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-bold text-slate-900">
                        Status Operasional Pendaftaran Antrean
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Matikan jika barbershop sedang istirahat atau tutup agar pelanggan tidak dapat mengambil antrean baru.
                    </p>
                </div>

                <button
                    type="button"
                    role="switch"
                    :aria-checked="form.is_open"
                    class="inline-flex items-center gap-2.5 self-start sm:self-center"
                    @click="form.is_open = !form.is_open"
                >
                    <span
                        class="relative inline-flex h-7 w-12 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200"
                        :class="form.is_open ? 'bg-forest-800' : 'bg-slate-300'"
                    >
                        <span
                            class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-sm transition duration-200"
                            :class="form.is_open ? 'translate-x-5' : 'translate-x-0'"
                        />
                    </span>
                    <span
                        class="text-xs font-bold"
                        :class="form.is_open ? 'text-forest-800' : 'text-rose-600'"
                    >
                        {{ form.is_open ? 'BUKA' : 'TUTUP' }}
                    </span>
                </button>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <AppInput
                    v-model="form.shop_name"
                    label="Nama Barbershop"
                    placeholder="Contoh: BarberQueue"
                    required
                    :error="form.errors.shop_name"
                />

                <AppInput
                    v-model="form.phone"
                    label="Nomor Telepon / WhatsApp Toko"
                    placeholder="Contoh: 081234567890"
                    required
                    :error="form.errors.phone"
                />
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Alamat Lengkap Barbershop <span class="text-rose-500">*</span>
                </label>
                <textarea
                    v-model="form.address"
                    rows="3"
                    required
                    placeholder="Contoh: Jl. Melati No. 12, Jakarta"
                    class="block w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2"
                    :class="
                        form.errors.address
                            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                            : 'border-slate-200 focus:border-forest-700 focus:ring-forest-700/15'
                    "
                />
                <p v-if="form.errors.address" class="mt-1.5 text-xs font-medium text-rose-600">
                    {{ form.errors.address }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <AppInput
                    v-model="form.opening_time"
                    type="time"
                    label="Jam Buka"
                    required
                    :error="form.errors.opening_time"
                />

                <AppInput
                    v-model="form.closing_time"
                    type="time"
                    label="Jam Tutup"
                    required
                    :error="form.errors.closing_time"
                />
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <AppButton
                    type="submit"
                    variant="primary"
                    size="md"
                    :loading="form.processing"
                >
                    Simpan Pengaturan
                </AppButton>
            </div>
        </form>

        <!-- Change Admin Password -->
        <form
            class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8 space-y-5"
            @submit.prevent="submitPassword"
        >
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-extrabold text-slate-900">
                    Ganti Password Admin
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Perbarui password akun admin secara berkala untuk menjaga keamanan dashboard.
                </p>
            </div>

            <AppInput
                v-model="passwordForm.current_password"
                type="password"
                label="Password Saat Ini"
                placeholder="Masukkan password saat ini"
                autocomplete="current-password"
                required
                :error="passwordForm.errors.current_password"
            />

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <AppInput
                    v-model="passwordForm.password"
                    type="password"
                    label="Password Baru"
                    placeholder="Minimal 8 karakter"
                    hint="Gunakan minimal 8 karakter yang sulit ditebak."
                    autocomplete="new-password"
                    required
                    :error="passwordForm.errors.password"
                />

                <AppInput
                    v-model="passwordForm.password_confirmation"
                    type="password"
                    label="Konfirmasi Password Baru"
                    placeholder="Ulangi password baru"
                    autocomplete="new-password"
                    required
                    :error="passwordForm.errors.password_confirmation"
                />
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <AppButton
                    type="submit"
                    variant="primary"
                    size="md"
                    :loading="passwordForm.processing"
                >
                    Perbarui Password
                </AppButton>
            </div>
        </form>
        </div>
    </AdminLayout>
</template>
