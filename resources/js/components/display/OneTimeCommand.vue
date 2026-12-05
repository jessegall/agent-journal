<script setup lang="ts">
import { computed } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Stack from "@components/layout/Stack.vue";
import TerminalBlock from "@components/display/TerminalBlock.vue";

/**
 * A one-line command that holds a one-time code: shown as it is, copied as a whole, with when it stops working. It
 * lives in the component's memory only and is never saved on the page; the slot says where to run it.
 */
const props = defineProps<{
    codeLine: string;
    expiresAt: string;
}>();

const expiryTime = computed(() => new Date(props.expiresAt).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }));
</script>

<template>
    <Stack gap="wide" data-one-time-command>
        <p class="text-small text-text-2"><slot /></p>
        <TerminalBlock language="sh">
            <template #actions>
                <CopyButton :text="codeLine" label="Copy the command" terminal data-copy-command />
            </template>
            <span class="select-all" data-one-time-command-line>{{ codeLine }}</span>
        </TerminalBlock>
        <p role="status" class="m-0 flex items-center gap-1.5 text-small text-tone-work" data-command-waiting>
            <Spinner />Waiting for you to run the command
        </p>
        <p class="m-0 text-small text-text-3" data-command-expiry>Expires at {{ expiryTime }}</p>
    </Stack>
</template>
