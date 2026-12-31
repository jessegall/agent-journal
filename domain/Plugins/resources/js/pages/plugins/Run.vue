<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { router, useForm, usePoll } from "@inertiajs/vue3";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { FindingFilterData, PluginRunPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingClean from "../../components/findings/FindingClean.vue";
import FindingDetails from "../../components/findings/FindingDetails.vue";
import FindingFiles from "../../components/findings/FindingFiles.vue";
import FindingFilters, { type FindingView } from "../../components/findings/FindingFilters.vue";
import FindingHead from "../../components/findings/FindingHead.vue";
import FindingLastCheck from "../../components/findings/FindingLastCheck.vue";
import FindingMissed from "../../components/findings/FindingMissed.vue";
import FindingOverview from "../../components/findings/FindingOverview.vue";
import FindingRunActions from "../../components/findings/FindingRunActions.vue";
import FindingSelectionBar from "../../components/findings/FindingSelectionBar.vue";
import FindingReview from "../../components/findings/FindingReview.vue";
import FindingTabs from "../../components/findings/FindingTabs.vue";
import GiveFindingsDialog from "../../components/findings/GiveFindingsDialog.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import {
    findingsHref,
    isNarrowed,
    NO_FILTER,
    overviewHref,
    type FindingPosition,
} from "../../composables/findingLinks";
import { incompleteCoverage } from "../../composables/findingCoverage";
import { useFindingSelection } from "../../composables/findingSelection";
import { fileFindings, pickedFindings, type GivenFindings } from "../../composables/givenFindings";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * One check of a project: how it stands and what it found, counted by rule and folder or listed by file, with the review
 * of an agent beside it. While it goes on or when it came to no result, the findings of the check before it stay below.
 * It reads again until the check has ended, since the start of a check is no event.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginRunPage>();

const POLL_MS = 2000;
const FILES_STEP = 200;

// ----------[ State ]----------

const hasDetails = ref(false);
const given = ref<GivenFindings | null>(null);
const openedPath = ref<string | null>(null);
const action = useForm({});

// ----------[ Composables ]----------

const refusal = usePluginRefusal();
const poll = usePoll(POLL_MS, { only: ["run"] }, { autoStart: false });

const selection = useFindingSelection(
    () => props.findings?.runId ?? props.run.runId,
    () => props.findings?.filter ?? NO_FILTER,
);

// ----------[ Computed ]----------

const state = computed(() => props.run.outcome.state);
const isOpen = computed(() => state.value === "queued" || state.value === "running");
const isLast = computed(() => props.findings !== null && props.findings.runId !== props.run.runId);
const isClean = computed(() => props.findings?.totals.findings === 0);

const missed = computed(() => incompleteCoverage(props.findings === null ? props.run.coverage : null));

const content = computed<FindingView | "none">(() => {
    if (props.findings?.listed === 0 && isNarrowed(props.findings.filter)) return "none";

    return view.value;
});

const run = computed(() => ({
    pluginId: props.run.pluginId,
    runId: props.findings?.runId ?? props.run.runId,
}));

const view = computed<FindingView>({
    get: () => (props.findings?.isByFile ? "files" : "rules"),
    set: (chosen) => visit(props.findings?.filter ?? NO_FILTER, chosen),
});

// ----------[ Watchers ]----------

watch(isOpen, (goesOn) => (goesOn ? poll.start() : poll.stop()), { immediate: true });

// ----------[ Methods ]----------

function send(href: string): void {
    action.post(href, { preserveScroll: true });
}

function hrefOf(filter: FindingFilterData, shown: FindingView, position: FindingPosition = {}): string {
    return overviewHref(props.run, filter, { ...position, ...(shown === "files" && { view: "files" }) });
}

function visit(filter: FindingFilterData, shown: FindingView = view.value): void {
    openedPath.value = null;
    router.visit(hrefOf(filter, shown), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ["findings"],
    });
}

function open(path: string | null): void {
    openedPath.value = path;
    if (path === null || props.findings === null) return;

    router.reload({ data: { opened: path }, only: ["opened"], preserveUrl: true, preserveErrors: true });
}

function fileHref(id: string): string {
    return findingsHref(run.value, props.findings?.filter ?? NO_FILTER, { at: id });
}

function finishGiving(): void {
    given.value = null;
    selection.clear();
}
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" named>
                <FindingRunActions
                    :run="props.run"
                    :pending="action.processing"
                    @send="send"
                    @details="hasDetails = true"
                />
            </PluginBar>
        </template>
        <template v-if="!given"><PluginRefusal :refusal="refusal" /></template>
        <FindingHead :run="props.run" :findings="isLast ? null : findings" />
        <FindingTabs :review="review">
            <template #review="{ review: asked }">
                <FindingReview :review="asked" :pending="action.processing" @stop="send" />
            </template>
            <template v-if="findings && isLast"><FindingLastCheck :findings="findings" /></template>
            <template v-if="findings && !isClean">
                <FindingFilters v-model:view="view" :findings="findings" @filter="visit($event)" />
                <SwitchCase :value="content">
                    <template #none>
                        <p
                            class="m-0 border-t border-line px-4 py-4 text-body text-text-3 sm:px-6"
                            data-finding-no-match
                        >
                            {{ translate("plugins.frontend.findings.no_match") }}
                        </p>
                    </template>
                    <template #files>
                        <FindingFiles
                            :files="findings.files"
                            :file-count="findings.listedFiles"
                            :opened="opened ?? null"
                            :opened-path="openedPath"
                            :selection="selection"
                            :can-give="props.run.actions.canGive"
                            :href-of="fileHref"
                            :more-href="hrefOf(findings.filter, 'files', { shown: findings.files.length + FILES_STEP })"
                            @open="open"
                            @give="given = fileFindings(findings.filter, $event)"
                        />
                        <FindingSelectionBar
                            :selection="selection"
                            :can-give="props.run.actions.canGive"
                            @give="given = pickedFindings(findings.filter, selection.picked.value)"
                        />
                    </template>
                    <template #rules>
                        <FindingOverview :run="props.run" :findings="findings" :is-last="isLast" />
                    </template>
                </SwitchCase>
            </template>
            <template v-if="findings && isClean && !isLast"><FindingClean :run="props.run" /></template>
            <template v-if="missed">
                <div class="border-t border-line pt-4 pb-6"><FindingMissed :coverage="missed" /></div>
            </template>
        </FindingTabs>
        <template v-if="hasDetails"><FindingDetails :run="props.run" @close="hasDetails = false" /></template>
        <template v-if="given">
            <GiveFindingsDialog
                :run="run"
                :given="given"
                :tasks-limit="tasksLimit"
                :agents="agents"
                @close="given = null"
                @done="finishGiving"
            />
        </template>
    </PluginPage>
</template>
