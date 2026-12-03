<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import Stack from "@components/layout/Stack.vue";
import TerminalBlock from "@components/display/TerminalBlock.vue";

/**
 * A one-line command that holds a one-time code: masked until shown, copied as a whole, with when it stops working. It
 * lives in the component's memory only and is never saved on the page; the slot says where to run it.
 */
const props = defineProps<{
    codeLine: string;
    expiresAt: string;
}>();

const isShown = ref(false);
const copyNotice = ref<string | null>(null);
const shownLine = computed(() => (isShown.value ? props.codeLine : "••••••••••••••••••••••••"));
const expiryTime = computed(() => new Date(props.expiresAt).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }));

async function copyLine(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.codeLine);
        copyNotice.value = "Copied.";
    } catch {
        copyNotice.value = "Copying was refused: show the command and select it.";
    }
}
</script>

<template>
    <Stack gap="wide" data-one-time-command>
        <p class="text-small text-text"><slot /></p>
        <TerminalBlock language="sh">
            <template #actions>
                <Button size="small" variant="bare" class="rounded-control px-2 py-1 text-term-text hover:bg-white/10"
                    :pressed="isShown" data-show-command @click="isShown = !isShown">{{ isShown ? "Hide" : "Show" }}</Button>
                <Button size="small" variant="bare" class="rounded-control px-2 py-1 text-term-text hover:bg-white/10"
                    data-copy-command @click="copyLine">Copy</Button>
            </template>
            <span class="select-all" data-one-time-command-line>{{ shownLine }}</span>
        </TerminalBlock>
        <InlineLoading data-command-expiry>Waiting for the command. It works once, until {{ expiryTime }}.</InlineLoading>
        <template v-if="copyNotice"><p class="text-small text-text-3" role="status">{{ copyNotice }}</p></template>
    </Stack>
</template>
