<script setup lang="ts">
import { computed, ref, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { FindingFilterData, FindingOverviewData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { isNarrowed } from "../../composables/findingLinks";
import { numberText } from "../../composables/findingNumbers";
import FindingFilterMenu from "./FindingFilterMenu.vue";

/**
 * What narrows the findings: a part of the file name, rules, a folder and only the new ones; and whether they are counted
 * by rule or listed by file. On a phone the filters stand behind one button.
 */

// ----------[ Types ]----------

export type FindingView = "rules" | "files";

// ----------[ Setup ]----------

const props = defineProps<{
    findings: FindingOverviewData;
}>();

const emit = defineEmits<{
    filter: [filter: FindingFilterData];
}>();

const view = defineModel<FindingView>("view", { required: true });

const VIEWS: readonly { value: FindingView; label: string }[] = [
    { value: "rules", label: translate("plugins.frontend.findings.rules") },
    { value: "files", label: translate("plugins.frontend.findings.files") },
];

const SEARCH_DELAY = 250;

// ----------[ State ]----------

const name = ref(props.findings.filter.name ?? "");
const isShownOnPhone = ref(isNarrowed(props.findings.filter));

// ----------[ Computed ]----------

const filter = computed(() => props.findings.filter);
const hasNew = computed(() => props.findings.totals.new !== null);
const folders = computed(() => (filter.value.folder === null ? [] : [filter.value.folder]));

const listed = computed(() =>
    [
        translate("plugins.frontend.findings.findings_count", {
            count: props.findings.listed,
            findings: numberText(props.findings.listed),
        }),
        translate("plugins.frontend.findings.files_count", {
            count: props.findings.listedFiles,
            files: numberText(props.findings.listedFiles),
        }),
    ].join(" · "),
);

// ----------[ Watchers ]----------

watch(
    () => props.findings.filter.name,
    (sent) => (name.value = sent ?? ""),
);

// ----------[ Methods ]----------

function change(values: Partial<FindingFilterData>): void {
    emit("filter", { ...filter.value, ...values });
}

function toggleRule(rule: string): void {
    const rules = filter.value.rules;

    change({ rules: rules.includes(rule) ? rules.filter((chosen) => chosen !== rule) : [...rules, rule] });
}

function toggleFolder(folder: string): void {
    change({ folder: filter.value.folder === folder ? null : folder });
}
</script>

<template>
    <div class="flex flex-none flex-wrap items-center gap-2 px-4 pb-3 sm:px-6 sm:pb-4" data-finding-filters>
        <div
            class="contents max-sm:order-1 max-sm:w-full max-sm:flex-wrap max-sm:gap-2"
            :class="isShownOnPhone ? 'max-sm:flex' : 'max-sm:hidden'"
        >
            <SearchField
                v-model="name"
                inset
                class="w-62.5 max-sm:w-full"
                :label="translate('plugins.frontend.findings.file_name')"
                :search-delay="SEARCH_DELAY"
                @search="change({ name: $event.trim() || null })"
            />
            <FindingFilterMenu
                :label="translate('plugins.frontend.findings.rule')"
                :choices="findings.ruleChoices"
                :chosen="filter.rules"
                @toggle="toggleRule"
                @clear="change({ rules: [] })"
            />
            <FindingFilterMenu
                :label="translate('plugins.frontend.findings.folder')"
                :choices="findings.folderChoices"
                :chosen="folders"
                @toggle="toggleFolder"
                @clear="change({ folder: null })"
            />
            <template v-if="hasNew">
                <BaseButton
                    class="h-7.5 flex-none rounded-button border px-2.5 text-field hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus max-sm:h-11 max-sm:px-3.5"
                    :class="filter.isNew ? 'border-border-3 bg-sel text-text' : 'border-border-2 text-text-2'"
                    :aria-pressed="filter.isNew"
                    data-finding-filter-new
                    @click="change({ isNew: !filter.isNew })"
                >
                    {{ translate("plugins.frontend.findings.new") }}
                </BaseButton>
            </template>
            <template v-if="isNarrowed(filter)">
                <span class="pl-2 text-body whitespace-nowrap text-text-3 tabular-nums" data-finding-listed>
                    {{ listed }}
                </span>
            </template>
        </div>
        <span class="flex-1 max-sm:hidden" />
        <SegmentedControl
            v-model="view"
            class="max-sm:flex max-sm:flex-1 [&>button]:max-sm:min-h-10 [&>button]:max-sm:flex-1"
            :label="translate('plugins.frontend.findings.view')"
            :items="VIEWS"
        />
        <BaseButton
            class="grid size-11 flex-none place-items-center rounded-button border border-border-2 text-text-2 aria-expanded:border-border-3 aria-expanded:bg-sel aria-expanded:text-text sm:hidden"
            :aria-label="translate('plugins.frontend.findings.filter')"
            :aria-expanded="isShownOnPhone"
            data-finding-filter-button
            @click="isShownOnPhone = !isShownOnPhone"
        >
            <Icon name="filter" :size="16" />
        </BaseButton>
    </div>
</template>
