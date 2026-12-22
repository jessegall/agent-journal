<script setup lang="ts">
import { computed, watch } from "vue";
import { useForm, usePoll } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FactItem from "@components/list/FactItem.vue";
import type { PluginRunPage } from "@generated/types/plugins";
import { dayTime, runTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBar from "../../components/PluginBar.vue";
import PluginColumns from "../../components/PluginColumns.vue";
import PluginCoverage from "../../components/PluginCoverage.vue";
import PluginCoverageBar from "../../components/PluginCoverageBar.vue";
import PluginDetails from "../../components/PluginDetails.vue";
import PluginFacts from "../../components/PluginFacts.vue";
import PluginFindings from "../../components/PluginFindings.vue";
import PluginLine from "../../components/PluginLine.vue";
import PluginMissed from "../../components/PluginMissed.vue";
import PluginOutcome from "../../components/PluginOutcome.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginProgress from "../../components/PluginProgress.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * One check of a project: how it stands, what it found, which rules it looked at and which not, and what exactly was
 * checked. It asks for news while the check has not ended.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginRunPage>>();

const POLL_MS = 2000;

// ----------[ Composables ]----------

const now = useNow();
const action = useForm({});
const refusal = usePluginRefusal();
const poll = usePoll(POLL_MS, { only: ["run"] }, { autoStart: false });

// ----------[ Computed ]----------

const state = computed(() => props.run.outcome.state);
const isOpen = computed(() => state.value === "queued" || state.value === "running");
const isClean = computed(() => state.value === "passed" || state.value === "findings");

const missed = computed(() => props.run.coverage?.skipped ?? []);

const time = computed(() => {
    const { queuedAt, startedAt, endedAt } = props.run.times;
    const began = dayTime(startedAt ?? queuedAt, now.value);
    if (!startedAt || !endedAt) return began;

    return `${began} · ${runTime(Date.parse(endedAt) - Date.parse(startedAt))}`;
});

const emptyText = computed(() =>
    translate(isClean.value ? "plugins.frontend.run.none" : "plugins.frontend.run.not_checked"),
);

// ----------[ Watchers ]----------

watch(isOpen, (goesOn) => (goesOn ? poll.start() : poll.stop()), { immediate: true });

// ----------[ Methods ]----------

function send(href: string): void {
    action.post(href, { preserveScroll: true });
}
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title">
                <template v-if="run.actions.cancelHref">
                    <SecondaryButton
                        :pending="action.processing"
                        data-plugin-cancel
                        @click="send(run.actions.cancelHref)"
                    >
                        {{ translate("plugins.frontend.run.cancel") }}
                    </SecondaryButton>
                </template>
                <template v-if="run.actions.retryHref">
                    <component
                        :is="isClean ? SecondaryButton : PrimaryButton"
                        :pending="action.processing"
                        data-plugin-retry
                        @click="send(run.actions.retryHref)"
                    >
                        {{ translate(isClean ? "plugins.frontend.run.again" : "plugins.frontend.run.retry") }}
                    </component>
                </template>
            </PluginBar>
        </template>
        <PluginRefusal :refusal="refusal" />
        <PluginOutcome :outcome="run.outcome" :started-at="run.times.startedAt" />
        <template v-if="run.coverage"><PluginCoverageBar :coverage="run.coverage" /></template>
        <PluginColumns has-line>
            <template #main>
                <template v-if="isOpen"><PluginProgress :times="run.times" /></template>
                <template v-if="!isClean && run.outcome.reason">
                    <PluginSection :title="translate('plugins.frontend.run.why')">
                        <ul>
                            <PluginLine icon="alert" :name="run.outcome.reason">
                                <template v-if="run.actions.checkoutHref">
                                    <SecondaryButton size="touch" :href="run.actions.checkoutHref">
                                        {{ translate("plugins.frontend.run.change_checkout") }}
                                    </SecondaryButton>
                                </template>
                            </PluginLine>
                        </ul>
                    </PluginSection>
                </template>
                <template v-if="missed.length > 0"><PluginMissed :rows="missed" /></template>
                <template v-if="!isOpen"><PluginFindings :files="run.files" :empty-text="emptyText" /></template>
                <template v-if="run.coverage"><PluginCoverage :coverage="run.coverage" /></template>
            </template>
            <template #side>
                <PluginSection :title="translate(isOpen ? 'plugins.frontend.run.checking' : 'plugins.frontend.run.checked')">
                    <PluginFacts :facts="run.facts" class="mt-1">
                        <FactItem :term="translate('plugins.frontend.run.time')">{{ time }}</FactItem>
                    </PluginFacts>
                </PluginSection>
                <PluginDetails :details="run.details" />
            </template>
        </PluginColumns>
    </PluginPage>
</template>
