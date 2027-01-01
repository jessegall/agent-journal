<script setup lang="ts">
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import CloseButton from "@components/button/CloseButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import ListBox from "@components/list/ListBox.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import type { ProjectUsageData } from "@generated/types/projects";
import { useUsages, type AskedName } from "../../composables/useUsages";
import { refusalWords, type RefusalWords } from "../../refusalWords";
import UsageRow from "./UsageRow.vue";
import UsageSubject from "./UsageSubject.vue";
import { DOUBT_WORDS, ROLE_WORDS } from "./usageWords";

/**
 * The card of a name: where it is declared, where it is used and where it may be, which opens a file on its line.
 */

// ----------[ Types ]----------

type Shown = { id: string; row: ProjectUsageData; does: string };

// ----------[ Setup ]----------

const props = defineProps<{
    filesKey: string | null;
    asked: (AskedName & { x: number; y: number }) | null;
}>();

const emit = defineEmits<{
    open: [path: string, line: number];
    close: [];
}>();

const LIST_ID = `usages-${useId()}`;

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);
const hidesImports = ref(false);

// ----------[ Composables ]----------

const { subjects, rows, searched, total, isSearching, isCut, refusal, ask, stop } = useUsages(props.filesKey);

// ----------[ Computed ]----------

const isOpen = computed(() => props.asked !== null);
const point = computed(() => (props.asked === null ? undefined : { x: props.asked.x, y: props.asked.y }));
const listed = computed(() => rows.value.filter((row) => !hidesImports.value || row.role !== "import"));

const sure = computed(() =>
    shownOf(
        listed.value.filter((row) => row.doubt === null),
        0,
    ),
);

const unsure = computed(() =>
    shownOf(
        listed.value.filter((row) => row.doubt !== null),
        sure.value.length,
    ),
);

const counts = computed(() => {
    const used = sure.value.filter(({ row }) => row.role !== "definition").length;
    const words = translate("code.frontend.usages.count", { count: used });

    if (unsure.value.length === 0) return words;

    return `${words} · ${translate("code.frontend.usages.possible_count", { count: unsure.value.length })}`;
});

const isChoosing = computed(() => (subjects.value?.length ?? 0) > 1 && rows.value.length === 0);
const choices = computed(() => (isChoosing.value ? (subjects.value ?? []) : []));
const title = computed(() => subjects.value?.[0] ?? "");
const active = computed(() => [...sure.value, ...unsure.value].find(({ id }) => id === activeId.value) ?? null);

const notice = computed<RefusalWords | null>(() => {
    if (refusal.value !== null) return refusalWords(refusal.value, "file");
    if (isSearching.value || rows.value.length > 0) return null;
    if (subjects.value?.length === 0) return { title: translate("code.frontend.usages.no_name") };

    return { title: translate("code.frontend.usages.none") };
});

// ----------[ Watchers ]----------

watch(
    () => props.asked,
    (asked) => {
        hidesImports.value = false;

        if (asked === null) stop();
        else ask(asked);
    },
    { immediate: true },
);

// ----------[ Methods ]----------

function shownOf(places: ProjectUsageData[], from: number): Shown[] {
    const ordered = [...places].sort((first, second) => Number(isDefinition(second)) - Number(isDefinition(first)));

    return ordered.map((row, index) => ({
        id: `${LIST_ID}-${from + index}`,
        row,
        does: row.doubt === null ? ROLE_WORDS[row.role] : DOUBT_WORDS[row.doubt],
    }));
}

function isDefinition(row: ProjectUsageData): boolean {
    return row.role === "definition";
}

function choose(subject: number): void {
    if (props.asked !== null) ask(props.asked, subject);
}

function openRow(row: ProjectUsageData): void {
    emit("open", row.path, row.line);
    emit("close");
}

function press(event: KeyboardEvent): void {
    list.value?.controlKeys(event);
}
</script>

<template>
    <Popover
        :open="isOpen"
        :label="translate('code.frontend.usages.label')"
        :point="point"
        :width="640"
        sheet-on-phone
        @update:open="(open: boolean) => open || emit('close')"
    >
        <div class="flex max-h-[min(420px,70dvh)] flex-col outline-none" tabindex="0" autofocus @keydown="press">
            <div class="flex flex-none items-center gap-3 border-b border-line px-3 py-1.5">
                <span class="min-w-0 truncate text-field font-semibold">{{ title }}</span>
                <span class="flex-1 text-small text-text-3">
                    <template v-if="subjects && !isChoosing">{{ counts }}</template>
                </span>
                <BaseButton
                    class="cursor-pointer text-small text-text-3 hover:text-text"
                    :aria-pressed="hidesImports"
                    @click="hidesImports = !hidesImports"
                >
                    {{ translate("code.frontend.usages.hide_imports") }}
                </BaseButton>
                <CloseButton :label="translate('code.frontend.usages.close')" @click="emit('close')" />
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <template v-if="notice">
                    <EmptyState :title="notice.title" :text="notice.text ?? notice.details" :icon="notice.icon" />
                </template>
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    :label="translate('code.frontend.usages.label')"
                    :aria-busy="isSearching"
                    class="flex flex-col p-1.5"
                >
                    <UsageSubject
                        v-for="(subject, index) in choices"
                        :id="`${LIST_ID}-${index}`"
                        :key="subject"
                        :name="subject"
                        :is-active="activeId === `${LIST_ID}-${index}`"
                        @choose="choose(index)"
                        @hover="activeId = `${LIST_ID}-${index}`"
                    />
                    <UsageRow
                        v-for="shown in sure"
                        :key="shown.id"
                        v-bind="shown"
                        :is-active="shown.id === activeId"
                        @choose="openRow(shown.row)"
                        @hover="activeId = shown.id"
                    />
                    <template v-if="unsure.length > 0">
                        <div class="px-2 pt-2 pb-1 text-small text-text-3" role="presentation">
                            {{ translate("code.frontend.usages.possible") }}
                        </div>
                    </template>
                    <UsageRow
                        v-for="shown in unsure"
                        :key="shown.id"
                        v-bind="shown"
                        :is-active="shown.id === activeId"
                        @choose="openRow(shown.row)"
                        @hover="activeId = shown.id"
                    />
                </ListBox>
            </div>
            <div class="flex flex-none justify-between gap-3 border-t border-line px-3 py-1.5 text-small text-text-3">
                <span class="min-w-0 truncate">
                    <template v-if="active">{{ active.row.path }}:{{ active.row.line }}</template>
                </span>
                <span class="flex-none">
                    <template v-if="isSearching">
                        {{ translate("code.frontend.usages.reading", { count: searched, total }) }}
                    </template>
                    <template v-else-if="isCut">{{ translate("code.frontend.usages.partial") }}</template>
                </span>
            </div>
        </div>
    </Popover>
</template>
