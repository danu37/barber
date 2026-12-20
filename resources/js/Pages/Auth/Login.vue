<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppButton from '@/Components/UI/AppButton.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Login Admin" />

    <CustomerLayout>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <div class="text-center">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                    Login Dashboard Admin
                </h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Masuk untuk mengelola antrean dan operasional barbershop
                </p>
            </div>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <AppInput
                    v-model="form.email"
                    type="email"
                    label="Alamat Email"
                    placeholder="admin@kuproycut.test"
                    autocomplete="username"
                    required
                    :disabled="form.processing"
                    :error="form.errors.email"
                />

                <AppInput
                    v-model="form.password"
                    type="password"
                    label="Kata Sandi"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password"
                />

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-forest-800 focus:ring-forest-700"
                        />
                        <span>Ingat sesi saya</span>
                    </label>

                    <Link href="/" class="text-xs font-semibold text-forest-800 hover:underline">
                        &larr; Beranda
                    </Link>
                </div>

                <div class="pt-2">
                    <AppButton
                        type="submit"
                        variant="primary"
                        size="lg"
                        block
                        :loading="form.processing"
                    >
                        Masuk ke Dashboard
                    </AppButton>
                </div>
            </form>
        </div>
    </CustomerLayout>
</template>
