<script setup lang="ts">
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import type { FindingMarkData, PluginFindingsPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import FindingCodePanel from "../../components/findings/FindingCodePanel.vue";
import FindingList from "../../components/findings/FindingList.vue";
import FindingRulePanel from "../../components/findings/FindingRulePanel.vue";
import FindingSelectionBar from "../../components/findings/FindingSelectionBar.vue";
import GiveFindingsDialog from "../../components/findings/GiveFindingsDialog.vue";
import { useFindingKeys } from "../../composables/findingKeys";
import { findingsHref, overviewHref } from "../../composables/findingLinks";
import { useFindingSelection } from "../../composables/findingSelection";
import { openFinding, pickedFindings, ruleFindings, type GivenFindings } from "../../composables/givenFindings";

/**
 * The findings of a check one by one: the files they are in beside the rule they are of, or beside the code of the open
 * one. The keys go through them.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginFindingsPage>();

const FILES_STEP = 100;

// ----------[ State ]----------

const given = ref<GivenFindings | null>(null);

// ----------[ Composables ]----------

const { copy } = useCopy();

const selection = useFindingSelection(
    () => props.list.runId,
    () => props.list.filter,
);

// ----------[ Computed ]----------

const open = computed(() => props.list.open);
const filter = computed(() => props.list.filter);
const overview = computed(() => overviewHref(props.list, { ...filter.value, rules: [] }));
const rulePage = computed(() => findingsHref(props.list, filter.value));
const closeHref = computed(() => (props.list.rule === null ? overview.value : rulePage.value));

const closeLabel = computed(() =>
    translate(props.list.rule === null ? "plugins.frontend.findings.overview" : "plugins.frontend.findings.rule"),
);

const moreHref = computed(() =>
    findingsHref(props.list, filter.value, {
        at: open.value?.id,
        shown: props.list.files.length + FILES_STEP,
    }),
);

// ----------[ Lifecycle ]----------

useFindingKeys(() => (open.value === null ? ruleKeys() : openKeys()));

// ----------[ Methods ]----------

function openKeys(): Record<string, () => void> {
    return {
        j: () => go(open.value?.nextId ?? null),
        k: () => go(open.value?.previousId ?? null),
        n: () => go(open.value?.nextFileId ?? null),
        x: pick,
        c: copyPath,
        g: give,
        Escape: () => router.visit(closeHref.value),
    };
}

function ruleKeys(): Record<string, () => void> {
    return {
        Enter: () => go(props.list.firstId),
        g: give,
        Escape: () => router.visit(overview.value),
    };
}

function hrefOf(id: string): string {
    return findingsHref(props.list, filter.value, { at: id });
}

function markHref(mark: FindingMarkData): string {
    return findingsHref(props.list, { ...filter.value, rules: [mark.code], isNew: false }, { at: mark.id });
}

function folderHref(folder: string): string {
    return findingsHref(props.list, { ...filter.value, folder });
}

function go(id: string | null): void {
    if (id === null) return;

    const isInFile = open.value?.marks.some((mark) => mark.id === id) ?? false;

    router.visit(hrefOf(id), {
        preserveState: true,
        preserveScroll: true,
        replace: open.value !== null,
        ...(isInFile && { only: ["list"] }),
    });
}

function filterByName(name: string): void {
    router.visit(findingsHref(props.list, { ...filter.value, name: name || null }, { at: open.value?.id }), {
        preserveState: true,
        replace: true,
        only: ["list"],
    });
}

function pick(): void {
    if (open.value !== null) selection.toggle(openFinding(open.value));
}

function copyPath(): void {
    if (open.value !== null) void copy(open.value.path);
}

function give(): void {
    if (!props.canGive) return;

    if (open.value !== null) given.value = pickedFindings(filter.value, [openFinding(open.value)]);
    else if (props.list.rule !== null) given.value = ruleFindings(filter.value, props.list.rule);
}

function finishGiving(): void {
    given.value = null;
    selection.clear();
}
</script>

<template>
    <div
        class="relative flex h-full min-h-0 max-sm:flex-col-reverse"
        :class="open === null ? 'max-sm:justify-end max-sm:overflow-y-auto' : ''"
        data-findings-page
    >
        <FindingList
            :list="list"
            :code="code ?? null"
            :more-href="moreHref"
            :href-of="hrefOf"
            :class="{ 'max-sm:hidden': open !== null }"
            @name="filterByName"
        />
        <template v-if="open">
            <FindingCodePanel
                :open="open"
                :code="code ?? null"
                :can-give="canGive"
                :selection="selection"
                :close-href="closeHref"
                :close-label="closeLabel"
                :href-of="markHref"
                @go="go"
                @give="give"
                @pick="pick"
                @copy="copyPath"
            />
        </template>
        <template v-else-if="list.rule">
            <FindingRulePanel
                :list="list"
                :rule="list.rule"
                :can-give="canGive"
                :first-href="list.firstId ? hrefOf(list.firstId) : null"
                :folder-href="folderHref"
                @give="give"
            />
        </template>
        <template v-else>
            <p class="m-0 flex-1 p-6 text-body text-text-3" data-finding-no-match>
                {{ translate("plugins.frontend.findings.no_match") }}
            </p>
        </template>
        <FindingSelectionBar
            :selection="selection"
            :can-give="canGive"
            @give="given = pickedFindings(filter, selection.picked.value)"
        />
        <template v-if="given">
            <GiveFindingsDialog
                :run="list"
                :given="given"
                :tasks-limit="tasksLimit"
                :agents="agents"
                @close="given = null"
                @done="finishGiving"
            />
        </template>
    </div>
</template>
