<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@library/Button";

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
const emit = defineEmits<{ cancel: [] }>();

const isShown = ref(false);
const copyNotice = ref<string | null>(null);
const shownLine = computed(() => (isShown.value ? props.codeLine : props.codeLine.replace(/Bearer [^"]+/, "Bearer ••••••")));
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
    <div class="flex flex-col gap-2" data-folder-report-line>
        <p class="text-small text-text">
            <template v-if="folderName !== null">
                Open a terminal in <b>{{ folderName }}</b> {{ where }} and run this command.
            </template>
            <template v-else>Open a terminal {{ where }} in the folder you want to add, and run this command.</template>
        </p>
        <code
            class="max-h-24 overflow-y-auto rounded-field bg-raised px-2 py-1.5 font-mono text-small break-all select-all"
            data-folder-report-command
            >{{ shownLine }}</code
        >
        <div class="flex items-center gap-2">
            <Button size="small" variant="bordered" data-copy-command @click="copyLine">Copy</Button>
            <Button size="small" variant="ghost" :pressed="isShown" data-show-command @click="isShown = !isShown">{{
                isShown ? "Hide" : "Show"
            }}</Button>
            <span class="text-small text-text-3" role="status">{{ copyNotice }}</span>
            <Button size="small" variant="ghost" class="ml-auto" data-cancel-command @click="emit('cancel')">Cancel</Button>
        </div>
        <p class="text-small text-text-3" data-command-expiry>
            Waiting for the command. It works once, until {{ expiryTime }}.
        </p>
    </div>
</template>
