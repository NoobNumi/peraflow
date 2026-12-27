<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { Eye, EyeOff } from '@lucide/vue';
import { ref } from 'vue'
import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/components/ui/input-group'

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const togglePasswordVisibility = () => {
    showPassword.value = !showPassword.value
}

const showConfirmPassword = ref(false);
const toggleConfirmPasswordVisibility = () => {
    showConfirmPassword.value = !showConfirmPassword.value
}

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase title="Create your account" description="Five short steps and you will see your first forecast.">

        <Head title="Register" />

        <form @submit.prevent="submit" class="flex flex-col gap-6 w-full">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input id="name" type="text" required autofocus tabindex="1" autocomplete="name" v-model="form.name"
                        placeholder="Full Name" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email Address</Label>
                    <Input id="email" type="email" required tabindex="2" autocomplete="email" v-model="form.email"
                        placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 w-full">

                    <div class="grid gap-2">
                        <Label for="password">Password</Label>
                        <InputGroup>
                            <InputGroupInput id="password" :type="showPassword ? 'text' : 'password'" required tabindex="3"
                                autocomplete="new-password" v-model="form.password" placeholder="Password" />
                            <InputGroupAddon align="inline-end">
                                <InputGroupButton aria-label="Toggle password visibility" type="button"
                                    title="Toggle password visibility" size="icon-xs" @click="togglePasswordVisibility">
                                    <Eye v-if="!showPassword" />
                                    <EyeOff v-if="showPassword" />
                                </InputGroupButton>
                            </InputGroupAddon>
                        </InputGroup>
                        <InputError :message="form.errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation">Confirm Password</Label>
                        <InputGroup>
                            <InputGroupInput id="password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" required tabindex="4"
                                autocomplete="new-password" v-model="form.password_confirmation"
                                placeholder="Confirm password" />
                                <InputGroupAddon align="inline-end">
                                    <InputGroupButton aria-label="Toggle password visibility" type="button"
                                        title="Toggle password visibility" size="icon-xs" @click="toggleConfirmPasswordVisibility">
                                        <Eye v-if="!showConfirmPassword" />
                                        <EyeOff v-if="showConfirmPassword" />
                                    </InputGroupButton>
                                </InputGroupAddon>
                        </InputGroup>
                        <InputError :message="form.errors.password_confirmation" />
                    </div>

                </div>

                <Button type="submit" class="mt-2 w-full text-white" tabindex="5" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Create account
                </Button>
            </div>

            <div class="text-start text-sm text-muted-foreground">
                Already have an account?
                <TextLink :href="route('login')" class="underline underline-offset-4" tabindex="6">Log in</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
