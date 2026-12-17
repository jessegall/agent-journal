<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed } from "vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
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

const page = usePage<{ updateLog?: string }>();

usePoll(POLL_INTERVAL, { only: ["updateLog"] }, { background: "pause" });

// ----------[ Computed ]----------

const updateLog = computed(() => page.props.updateLog);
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
        <pre
            class="max-h-[60vh] overflow-auto bg-term px-5 py-4 font-mono text-badge leading-[1.55] text-term-out"
            data-update-log
            v-text="updateLog"
        ></pre>
    </ReadingDialog>
</template>
