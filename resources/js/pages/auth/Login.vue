<script setup lang="ts">
import bg from '@/assets/img/bg.png';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    otpRequestedEmail?: string | null;
}>();

const form = useForm({
    email: props.otpRequestedEmail ?? '',
    otp: '',
    remember: false,
});

const requestedEmail = ref(props.otpRequestedEmail ?? '');

watch(
    () => props.otpRequestedEmail,
    (value) => {
        requestedEmail.value = value ?? '';

        if (value && !form.email) {
            form.email = value;
        }
    },
);

const otpStepVisible = computed(() => requestedEmail.value !== '' && requestedEmail.value === form.email);
const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const sendOtp = () => {
    form.clearErrors();

    form.post(route('login.otp.send'), {
        preserveScroll: true,
        onSuccess: () => {
            requestedEmail.value = form.email;
            form.reset('otp');
        },
    });
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('otp'),
    });
};
</script>

<template>
    <Head title="Log in" />

    <div class="grid min-h-svh lg:grid-cols-2">
        <div class="flex flex-col gap-4 p-6 md:p-10">
            <div class="flex flex-1 items-center justify-center">
                <div class="w-full max-w-sm">
                    <div class="mb-8 flex flex-col items-center">
                        <Link :href="route('home')" class="flex flex-col items-center gap-2 font-medium">
                            <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                                <AppLogoIcon class="size-9 fill-current text-[var(--foreground)] dark:text-white" />
                            </div>
                        </Link>

                        <div class="text-center">
                            <h1 class="text-xl font-medium">{{ appName }}</h1>
                            <p class="mt-2 text-sm text-muted-foreground">Sign in with your email address and a one-time password.</p>
                        </div>
                    </div>

                    <div v-if="status" class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="flex flex-col gap-6">
                        <div class="grid gap-6">
                            <div class="grid gap-2">
                                <Label for="email">Email address</Label>
                                <Input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="email@example.com"
                                />
                                <InputError :message="form.errors.email" />
                            </div>

                            <div v-if="otpStepVisible" class="rounded-xl border border-border/70 bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                                Enter the 6-digit OTP we sent to <span class="font-medium text-foreground">{{ requestedEmail }}</span
                                >.
                            </div>

                            <div v-if="otpStepVisible" class="grid gap-2">
                                <Label for="otp">One-time password</Label>
                                <Input
                                    id="otp"
                                    v-model="form.otp"
                                    inputmode="numeric"
                                    maxlength="6"
                                    pattern="[0-9]*"
                                    autocomplete="one-time-code"
                                    placeholder="123456"
                                />
                                <InputError :message="form.errors.otp" />
                            </div>

                            <div v-if="otpStepVisible" class="flex items-center justify-between">
                                <Label for="remember" class="flex items-center space-x-3">
                                    <Checkbox id="remember" v-model="form.remember" />
                                    <span>Remember me</span>
                                </Label>

                                <button
                                    type="button"
                                    class="text-sm font-medium text-primary transition hover:underline"
                                    :disabled="form.processing"
                                    @click="sendOtp"
                                >
                                    Resend OTP
                                </button>
                            </div>

                            <Button v-if="!otpStepVisible" type="button" class="mt-2 w-full" :disabled="form.processing" @click="sendOtp">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Send OTP
                            </Button>

                            <Button v-else type="submit" class="mt-2 w-full" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Verify and log in
                            </Button>
                        </div>

                        <div v-if="canResetPassword" class="text-center text-sm text-muted-foreground">
                            Need a password reset instead?
                            <TextLink :href="route('password.request')">Reset password</TextLink>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="relative hidden lg:block">
            <img
                :src="bg"
                alt="School management illustration"
                class="absolute top-1/2 left-1/2 w-3/7 max-w-[600px] -translate-x-1/2 -translate-y-1/2 object-cover"
            />
        </div>
    </div>
</template>
