<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { onMounted, onScopeDispose, ref } from "vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import TextLink from "@components/Text/TextLink.vue";
import type { DeviceLoginCheck, DeviceLoginCode } from "@/generated/types/all";

const props = defineProps<{ service: string; address: string; checkAddress: string }>();
const emit = defineEmits<{ back: []; connected: [] }>();
const code = ref<DeviceLoginCode>();
const error = ref<string>();
const request = useHttp({});
let timer: ReturnType<typeof setTimeout>;
let closed = false;

function schedule(waitSeconds: number): void {
    if (closed) return;

    timer = setTimeout(() => { void check(); }, waitSeconds * 1_000);
}

async function begin(): Promise<void> {
    try {
        await request.post(props.address, { onSuccess: (reply) => {
            code.value = reply as DeviceLoginCode;
            schedule(code.value.waitSeconds);
        } });
    } catch {
        error.value = `The journal could not start sign-in with ${props.service}.`;
    }
}

async function check(): Promise<void> {
    try {
        await request.post(props.checkAddress, { onSuccess: (reply) => {
            const result = reply as DeviceLoginCheck;
            if (closed) return;
            if (result.isConnected) {
                emit("connected");
                return;
            }
            if (result.error) {
                error.value = result.error;
                return;
            }
            schedule(result.waitSeconds);
        } });
    } catch {
        error.value = `The journal could not check sign-in with ${props.service}.`;
    }
}

onMounted(() => { void begin(); });
onScopeDispose(() => {
    closed = true;
    clearTimeout(timer);
});
</script>

<template>
    <div class="space-y-3">
        <p v-if="error" role="alert" class="text-small text-danger">{{ error }}</p>
        <template v-else-if="code">
            <p class="text-small text-text-3">Enter this code on {{ service }}.</p>
            <p class="font-mono text-title font-semibold tracking-wider">{{ code.userCode }}</p>
            <TextLink :href="code.verificationAddress" target="_blank" rel="noopener noreferrer">Open {{ service }}</TextLink>
            <InlineLoading>Waiting for {{ service }}…</InlineLoading>
        </template>
        <InlineLoading v-else>Getting a sign-in code…</InlineLoading>
        <Button size="small" variant="bare" @click="emit('back')">Other ways to connect</Button>
    </div>
</template>
