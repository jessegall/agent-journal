<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import type { UpdateLogData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * What the last update printed, read again every few seconds while it is open.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: UpdateLogData;
}>();

const POLL_INTERVAL = 2000;

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["dialog"], preserveUrl: true }, { background: "pause" });
</script>

<template>
    <OpenedDialog
        :title="translate('core.frontend.settings.update_log_dialog.title')"
        :close-label="translate('core.frontend.settings.update_log_dialog.close')"
        size="lg"
        body-height="tall"
    >
        <div class="h-full" data-update-log>
            <TerminalScreen :content="content?.log ?? undefined">
                <pre class="m-0 px-3 py-2 whitespace-pre-wrap text-term-out" v-text="content?.log"></pre>
            </TerminalScreen>
        </div>
    </OpenedDialog>
</template>
