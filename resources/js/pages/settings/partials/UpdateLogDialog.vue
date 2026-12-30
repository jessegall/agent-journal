<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, shallowRef, watch } from "vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import PrintedCommand from "@components/terminal/PrintedCommand.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import type { UpdateLogData } from "@/generated/types/core";
import { journalEcho } from "@shared/echo";
import { reloadProps } from "@shared/partialReloads";
import { signedInActorId } from "@shared/signedInActor";
import { translate } from "@shared/translate";

/**
 * What the last or running update printed; new lines of a running one come in by themselves. It is read again when the
 * update starts or ends, when the connection is back and when lines were missed.
 */

// ----------[ Types ]----------

interface AddedLines {
    after: number;
    lines: string[];
}

// ----------[ Setup ]----------

const props = defineProps<{
    content?: UpdateLogData;
}>();

/** A name of our own starts with a dot, or Echo listens for an event of Laravel. */
const LOG_SHOWN = ".UpdateLogShown";
const COMMAND = "./update.sh";

// ----------[ State ]----------

const shown = shallowRef<UpdateLogData | null>(null);

// ----------[ Composables ]----------

const page = usePage();
const channel = journalEcho().private(`journal.user.${signedInActorId()}`);
const stopFollowingConnection = journalEcho().connector.onConnectionChange(readWhenBack);

// ----------[ Computed ]----------

const status = computed(() => page.props.updateBar?.status);
const output = computed(() => shown.value?.lines.join("\n") ?? null);

// ----------[ Watchers ]----------

watch(() => props.content, take, { immediate: true });
watch(status, readAgain);

// ----------[ Lifecycle ]----------

channel.listen(LOG_SHOWN, add);

onBeforeUnmount(() => {
    channel.stopListening(LOG_SHOWN, add);
    stopFollowingConnection();
});

// ----------[ Methods ]----------

function take(content: UpdateLogData | undefined): void {
    shown.value = content ?? null;
}

/** Puts new lines behind those that are there; the lines of a new update take the place of all. */
function add({ after, lines }: AddedLines): void {
    const log = shown.value;

    if (after === 0) {
        shown.value = { before: 0, lines };
    } else if (log === null || after < log.before || after > log.before + log.lines.length) {
        readAgain();
    } else {
        shown.value = { before: log.before, lines: [...log.lines.slice(0, after - log.before), ...lines] };
    }
}

function readWhenBack(connection: string): void {
    if (connection === "connected") readAgain();
}

function readAgain(): void {
    reloadProps({ only: ["dialog"], preserveUrl: true });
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
            <TerminalScreen :content="output">
                <PrintedCommand
                    :command="COMMAND"
                    :output="output"
                    :empty-text="translate('core.frontend.settings.update_log_dialog.empty')"
                />
            </TerminalScreen>
        </div>
    </OpenedDialog>
</template>
