<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed } from "vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import type { UpdateLogDialogData } from "@/generated/types/core";

/**
 * What the last update printed, read when the dialog opens and again every few seconds while it is open.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: UpdateLogDialogData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const POLL_INTERVAL = 2000;

// ----------[ Composables ]----------

const page = usePage<{ updateLog?: string | null }>();

// ----------[ Computed ]----------

const updateLog = computed(() => page.props.updateLog);

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["updateLog"] }, { background: "pause" });
</script>

<template>
    <ReadingDialog
        :title="dialog.title"
        size="lg"
        only="updateLog"
        :waiting-text="dialog.readingText"
        :close-label="dialog.closeLabel"
        @close="emit('close')"
    >
        <div class="h-[60vh]" data-update-log>
            <TerminalScreen :content="updateLog">
                <pre class="m-0 px-3 py-2 whitespace-pre-wrap text-term-out" v-text="updateLog"></pre>
            </TerminalScreen>
        </div>
    </ReadingDialog>
</template>
