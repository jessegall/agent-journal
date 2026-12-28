<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import type { UpdateLogData } from "@/generated/types/core";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";

/**
 * What the last update printed, read again while the update works and once more when it is over.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: UpdateLogData;
}>();

const POLL_INTERVAL = 2000;

// ----------[ Composables ]----------

const page = usePage();

const { start, stop } = usePoll(
    POLL_INTERVAL,
    { only: ["dialog"], preserveUrl: true },
    { autoStart: false, background: "pause" },
);

// ----------[ Computed ]----------

const isWorking = computed(() => page.props.updateBar?.status === "working");

// ----------[ Watchers ]----------

watch(isWorking, followUpdate);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (isWorking.value) start();
});

// ----------[ Methods ]----------

function followUpdate(): void {
    if (isWorking.value) {
        start();
    } else {
        stop();
        reloadProps({ only: ["dialog"], preserveUrl: true });
    }
}
</script>

<template>
    <OpenedDialog
        :title="translate('core.frontend.settings.update_log_dialog.title')"
        :close-label="translate('core.frontend.words.close')"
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
