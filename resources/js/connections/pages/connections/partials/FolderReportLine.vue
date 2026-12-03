<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@library/Button";
import InlineLoading from "@library/InlineLoading";
import Stack from "@library/Stack";
import TerminalBlock from "@library/TerminalBlock";

/**
 * The one command that adds a folder: masked until shown, copied as a whole, with when it stops working. It holds a
 * one-time code, so it lives in this dialog only and is never saved on the page.
 */
const props = defineProps<{
    codeLine: string;
    expiresAt: string;
    folderName: string | null;
    isLocalInstallation: boolean;
}>();

const isShown = ref(false);
const copyNotice = ref<string | null>(null);
const shownLine = computed(() => (isShown.value ? props.codeLine : "••••••••••••••••••••••••"));
const expiryTime = computed(() => new Date(props.expiresAt).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }));
const where = computed(() => (props.isLocalInstallation ? "on this computer" : "on the server"));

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
    <Stack gap="wide" data-folder-report-line>
        <p class="text-small text-text">
            <template v-if="folderName !== null">
                Open a terminal in <b>{{ folderName }}</b> {{ where }} and run this command.
            </template>
            <template v-else>Open a terminal {{ where }} in the folder you want to add, and run this command.</template>
        </p>
        <TerminalBlock language="sh">
            <template #actions>
                <Button size="small" variant="bare" class="rounded-control px-2 py-1 text-term-text hover:bg-white/10"
                    :pressed="isShown" data-show-command @click="isShown = !isShown">{{ isShown ? "Hide" : "Show" }}</Button>
                <Button size="small" variant="bare" class="rounded-control px-2 py-1 text-term-text hover:bg-white/10"
                    data-copy-command @click="copyLine">Copy</Button>
            </template>
            <span class="select-all" data-folder-report-command>{{ shownLine }}</span>
        </TerminalBlock>
        <InlineLoading data-command-expiry>Waiting for the command. It works once, until {{ expiryTime }}.</InlineLoading>
        <template v-if="copyNotice"><p class="text-small text-text-3" role="status">{{ copyNotice }}</p></template>
    </Stack>
</template>
