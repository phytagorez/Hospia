<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { login } from '@/routes';
import { request as forgot } from '@/routes/password';

const props = defineProps<{
    mode: 'register' | 'forgot' | 'reset';
    action: string;
    email?: string;
    token?: string;
}>();

const titles = {
    register: 'Daftar akun',
    forgot: 'Lupa kata sandi',
    reset: 'Atur ulang kata sandi',
};

const descriptions = {
    register:
        'Buat akun dengan nama, email, dan kata sandi. Setelah mendaftar, isi data pasien di Profil.',
    forgot: 'Masukkan email akun Anda untuk menerima tautan pemulihan.',
    reset: 'Buat kata sandi baru untuk akun Anda.',
};

const form = useForm({
    name: '',
    email: props.email ?? '',
    token: props.token ?? '',
    password: '',
    password_confirmation: '',
});
const settingPassword = computed(() => props.mode !== 'forgot');

function submit() {
    form.post(props.action, {
        preserveScroll: true,
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <ClinicLayout :title="titles[mode]" public-page>
        <form
            class="card mx-auto my-5 flex max-w-md flex-col gap-4 sm:my-9 sm:p-8"
            @submit.prevent="submit"
        >
            <div class="mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ titles[mode] }}
                </h1>
                <p
                    class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300"
                >
                    {{ descriptions[mode] }}
                </p>
            </div>

            <label v-if="mode === 'register'" class="field">
                <span>Nama lengkap <RequiredMark /></span>
                <input
                    v-model="form.name"
                    name="name"
                    autocomplete="name"
                    maxlength="150"
                    required
                />
            </label>
            <label class="field">
                <span>Email <RequiredMark /></span>
                <input
                    v-model="form.email"
                    name="email"
                    type="email"
                    autocomplete="username"
                    spellcheck="false"
                    maxlength="254"
                    required
                />
            </label>
            <template v-if="settingPassword">
                <div class="field">
                    <label for="password">
                        {{
                            mode === 'reset' ? 'Kata sandi baru' : 'Kata sandi'
                        }}
                        <RequiredMark />
                    </label>
                    <PasswordInput
                        id="password"
                        name="password"
                        v-model="form.password"
                        autocomplete="new-password"
                        minlength="12"
                        aria-describedby="password-hint"
                        required
                    />
                    <span id="password-hint" class="font-normal">
                        Gunakan minimal 12 karakter.
                    </span>
                </div>
                <div class="field">
                    <label for="password-confirmation"
                        >Konfirmasi kata sandi <RequiredMark
                    /></label>
                    <PasswordInput
                        id="password-confirmation"
                        name="password_confirmation"
                        v-model="form.password_confirmation"
                        field-name="konfirmasi kata sandi"
                        autocomplete="new-password"
                        minlength="12"
                        required
                    />
                </div>
            </template>
            <button type="submit" class="btn" :disabled="form.processing">
                {{
                    form.processing
                        ? 'Memproses…'
                        : mode === 'register'
                          ? 'Daftar akun'
                          : mode === 'reset'
                            ? 'Simpan kata sandi'
                            : 'Kirim tautan'
                }}
            </button>
            <p class="text-center text-sm text-slate-600 dark:text-slate-300">
                <template v-if="mode === 'register'"
                    >Sudah punya akun?</template
                >
                <Link
                    :href="login()"
                    class="font-semibold text-blue-700 hover:underline dark:text-blue-300"
                >
                    {{
                        mode === 'register'
                            ? 'Masuk'
                            : 'Kembali ke halaman masuk'
                    }}
                </Link>
            </p>
            <Link
                v-if="mode === 'reset' && form.errors.email"
                :href="forgot()"
                class="text-center text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300"
                >Minta tautan baru</Link
            >
        </form>
    </ClinicLayout>
</template>
