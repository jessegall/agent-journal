<script setup lang="ts">
import { onMounted, watch } from "vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TextLink from "@components/Text/TextLink.vue";
import { useGithubDeviceAttempt } from "./useGithubDeviceAttempt";

const props = defineProps<{ service: string; address: string; pollAddress: string; cancelAddress: string }>();
const emit = defineEmits<{ back: []; connected: [] }>();
const attempt = useGithubDeviceAttempt({ begin: props.address, poll: props.pollAddress, cancel: props.cancelAddress });

watch(attempt.status, (status) => {
    if (status === "connected") emit("connected");
});

function leave(): void {
    void attempt.cancel();
    emit("back");
}

onMounted(() => { void attempt.begin(); });
</script>

<template>
    <div class="space-y-3">
        <SwitchCase :value="attempt.status.value">
            <template #starting>
                <InlineLoading>Getting a sign-in code…</InlineLoading>
            </template>
            <template #waiting>
                <template v-if="attempt.code.value">
                    <p class="text-small text-text-3">Enter this code on {{ service }}.</p>
                    <p class="font-mono text-title font-semibold tracking-wider">{{ attempt.code.value.userCode }}</p>
                    <TextLink :href="attempt.code.value.verificationAddress" target="_blank" rel="noopener noreferrer">
                        Open {{ service }}
                    </TextLink>
                </template>
                <InlineLoading>Waiting for {{ service }}…</InlineLoading>
            </template>
            <template #connected>
                <InlineLoading>Connecting your {{ service }} account…</InlineLoading>
            </template>
            <template #invalid>
                <p role="alert" class="text-small text-danger">{{ service }} sent an answer the journal could not read.</p>
                <Button size="small" @click="attempt.retry">Retry</Button>
            </template>
            <template #failed>
                <p role="alert" class="text-small text-danger">The journal could not reach the server.</p>
                <Button size="small" @click="attempt.retry">Retry</Button>
            </template>
            <template #refused>
                <p role="alert" class="text-small text-danger">
                    Two {{ service }} sign-ins already run. Cancel one of them, then start again.
                </p>
                <Button size="small" @click="attempt.begin">Start again</Button>
            </template>
            <template #validation>
                <p role="alert" class="text-small text-danger">This sign-in is no longer valid.</p>
                <Button size="small" @click="attempt.begin">Start again</Button>
            </template>
            <template #default>
                <p role="alert" class="text-small text-danger">This {{ service }} sign-in has ended.</p>
                <Button size="small" @click="attempt.begin">Start again</Button>
            </template>
        </SwitchCase>
        <Button size="small" variant="bare" @click="leave">Other ways to connect</Button>
    </div>
</template>
