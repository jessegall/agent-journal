<script setup lang="ts">
import { onMounted, ref } from "vue";
import { clockTime } from "@shared/format";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A one-time command to run elsewhere, with the line above it, a waiting line and when it stops working, shown on
 * the viewer's own clock.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: string;
    command: string;
    showLabel: string;
    copyLabel: string;
    copiedLabel: string;
    waitingLabel: string;
    expiresLabel: string;
    expiresAt: string;
}>();

// ----------[ State ]----------

const expiry = ref("");

// ----------[ Lifecycle ]----------

onMounted(() => {
    expiry.value = clockTime(props.expiresAt);
});
</script>

<template>
    <div class="flex flex-col gap-2" data-setup-command>
        <span class="text-small text-text-2">{{ line }}</span>
        <OneTimeCommand
            :command="command"
            :show-label="showLabel"
            :copy-label="copyLabel"
            :copied-label="copiedLabel"
        />
        <div class="flex items-center justify-between text-small text-text-3">
            <span class="flex items-center gap-1.5" data-setup-waiting>
                <Spinner />
                {{ waitingLabel }}
            </span>
            <span data-setup-expires>{{ expiresLabel }} {{ expiry }}</span>
        </div>
    </div>
</template>
