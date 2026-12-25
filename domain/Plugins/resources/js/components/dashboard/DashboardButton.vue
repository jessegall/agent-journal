<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { DashboardButtonBlockData } from "@generated/types/plugins";
import { shortMoment, span } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { usePluginSend } from "../../composables/pluginSend";
import DashboardSign from "./DashboardSign.vue";

/**
 * Runs a tool of the plugin: its time with Stop while that runs, and when it ended. What a tool printed shows below the
 * button for who pressed it, until the page is left. It stands in a row that wraps.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardButtonBlockData;
}>();

// ----------[ State ]----------

const isPressedHere = ref(false);

// ----------[ Composables ]----------

const send = usePluginSend();
const now = useNow();

// ----------[ Computed ]----------

const isBusy = computed(() => props.block.status === "busy");
const elapsed = computed(() => (props.block.since === null ? null : span(props.block.since, now.value)));
const ended = computed(() => (props.block.endedAt === null ? null : shortMoment(props.block.endedAt, now.value)));
const text = computed(() => (isPressedHere.value && !isBusy.value ? props.block.text : null));

// ----------[ Methods ]----------

function press(): void {
    isPressedHere.value = true;
    send(props.block.pressHref);
}
</script>

<template>
    <div class="contents" data-dashboard-button :data-status="block.status">
        <div class="flex min-h-8 flex-none items-center gap-2 text-body text-text-2 tabular-nums">
            <template v-if="isBusy">
                <Spinner size="md" />
                <span>{{ block.busyWord }}</span>
                <template v-if="elapsed">
                    <span class="text-text-3">{{ elapsed }}</span>
                </template>
                <template v-if="block.stopHref">
                    <SecondaryButton size="touch" data-dashboard-stop @click="send(block.stopHref)">
                        {{ translate("plugins.frontend.dashboard.stop") }}
                    </SecondaryButton>
                </template>
            </template>
            <template v-else>
                <template v-if="ended">
                    <DashboardSign :tone="block.status === 'failed' ? 'danger' : 'good'" />
                    <template v-if="block.status === 'failed'">
                        <span>{{ translate("plugins.frontend.dashboard.button_failed") }}</span>
                    </template>
                    <span class="text-text-3">{{ ended }}</span>
                </template>
                <SecondaryButton size="touch" data-dashboard-press @click="press">{{ block.label }}</SecondaryButton>
            </template>
        </div>
        <template v-if="text">
            <pre
                class="m-0 max-h-60 min-w-0 basis-full overflow-auto rounded-card border border-border bg-surface p-3 font-mono text-small whitespace-pre-wrap wrap-anywhere text-text"
                tabindex="0"
                data-dashboard-output
                v-text="text"
            />
        </template>
    </div>
</template>
