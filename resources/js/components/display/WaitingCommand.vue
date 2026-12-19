<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { clockTime } from "@shared/format";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A one-time command to run elsewhere, with the line above it, a waiting line and when it stops working, shown on
 * the viewer's own clock. It says so once the command ran out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: string;
    command: string;
    copyLabel: string;
    copiedLabel: string;
    waitingLabel: string;
    expiresLabel: string;
    expiresAt: string;
}>();

const emit = defineEmits<{
    expire: [];
}>();

const MARGIN = 1000;

// ----------[ State ]----------

const expiry = ref("");
const timer = ref<number>();

// ----------[ Watchers ]----------

watch(() => props.expiresAt, followExpiry);

// ----------[ Lifecycle ]----------

onMounted(followExpiry);
onBeforeUnmount(stopTimer);

// ----------[ Methods ]----------

function followExpiry(): void {
    stopTimer();

    expiry.value = clockTime(props.expiresAt);
    timer.value = window.setTimeout(() => emit("expire"), Date.parse(props.expiresAt) - Date.now() + MARGIN);
}

function stopTimer(): void {
    window.clearTimeout(timer.value);
}
</script>

<template>
    <div class="flex flex-col gap-2" data-setup-command>
        <span class="text-small text-text-2">{{ line }}</span>
        <TerminalCommand :command="command" :copy-label="copyLabel" :copied-label="copiedLabel" />
        <div class="flex items-center justify-between text-small text-text-3">
            <span class="flex items-center gap-1.5" data-setup-waiting>
                <Spinner />
                {{ waitingLabel }}
            </span>
            <span data-setup-expires>{{ expiresLabel }} {{ expiry }}</span>
        </div>
    </div>
</template>
