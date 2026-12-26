<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ProcessProgressBar from "@components/feedback/ProcessProgressBar.vue";
import ProcessState from "@components/feedback/ProcessState.vue";
import ListItem from "@components/list/ListItem.vue";
import { useTimeLeft } from "@/composables/useTimeLeft";
import { useProcessProgress } from "@shared/processProgress";
import { useShownPaths } from "@shared/shownPath";
import { translate } from "@shared/translate";
import type { ProcessItemData } from "@/generated/types/core";

/**
 * A process on its line: its name, what it is and how far it is, with its bar when it prints that and Stop at its end. The
 * whole line opens its output, and Stop lies over the room the line leaves for it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: ProcessItemData;
    selected?: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const progress = useProcessProgress(runningId, () => props.item.state.progress);
const { minutesLeft } = useTimeLeft(() => progress.value, elapsedMs);

// ----------[ Computed ]----------

const progressNote = computed(() => {
    if (minutesLeft.value !== null) {
        return translate("core.frontend.process.time_left", { minutes: minutesLeft.value });
    }

    const step = progress.value?.step ?? 1;

    return step === 1 ? "" : translate("core.frontend.process.step", { step });
});

// ----------[ Methods ]----------

function runningId(): string | null {
    return props.item.state.runningSince === null ? null : props.item.id;
}

function elapsedMs(): number {
    return props.item.state.runningSince === null ? 0 : Date.now() - Date.parse(props.item.state.runningSince);
}
</script>

<template>
    <div class="group/item relative" :data-process="item.id">
        <Link :href="item.href" class="group/link block outline-none" preserve-scroll preserve-state>
            <ListItem variant="panel" opens static :selected="selected" :dim="item.hasEnded">
                <template #title>{{ shown(item.name) }}</template>
                <template #subline>
                    <ProcessState :state="item.state" />
                    <span class="ml-2">{{ item.facts }}</span>
                </template>
                <template #trail>
                    <template v-if="progress && !item.hasEnded">
                        <ProcessProgressBar :progress="progress" :note="progressNote" />
                    </template>
                    <template v-if="item.stop"><span class="w-12 flex-none" data-process-stop-room /></template>
                </template>
            </ListItem>
        </Link>
        <template v-if="item.stop">
            <div class="absolute top-1/2 right-4 z-1 flex -translate-y-1/2" data-process-stop>
                <PageActionButton :action="item.stop" />
            </div>
        </template>
    </div>
</template>
