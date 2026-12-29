<script setup lang="ts" generic="Value extends string | number">
import type { DialogReferenceData } from "@generated/types/core";
import { useDialog } from "@shared/useDialog";
import BaseButton from "@components/button/BaseButton.vue";
import { computed, ref, shallowRef, useId, useTemplateRef, watch } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import Popover from "@components/menu/Popover.vue";
import SearchField from "@components/form/SearchField.vue";
import SelectOption from "@components/form/SelectOption.vue";
import { optionIdIn } from "@components/list/optionIds";
import { translate } from "@shared/translate";

/**
 * A choice of one value: a field that opens a list as wide as itself, with a search field above more than SEARCH_FROM
 * options. The pointer and the keys move one highlight: the arrows wrap, Home and End jump, Enter chooses and Escape
 * closes. The lead slot draws what stands before the name of an option, such as the mark of a program. With
 * `searchesServer` only some options are given: the words go out as `search` once typing stops, and what was chosen
 * stays shown when the answer leaves it out.
 */

// ----------[ Types ]----------

export type SelectChoice<Choice extends string | number> = {
    value: Choice;
    label: string;
    disabled?: boolean;
    note?: string | null;
    dialog?: DialogReferenceData | null;
    icon?: IconName | null;
};

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        options: readonly SelectChoice<Value>[];
        placeholder?: string;
        invalid?: boolean;
        disabled?: boolean;
        searchLabel?: string;
        narrow?: boolean;
        hidesLine?: boolean;
        searchesServer?: boolean;
        size?: "normal" | "small" | "chip" | "bare";
    }>(),
    {
        placeholder: translate("core.frontend.form.select.choose_one"),
        invalid: false,
        disabled: false,
        searchLabel: translate("core.frontend.form.select.search"),
        narrow: false,
        hidesLine: false,
        searchesServer: false,
        size: "normal",
    },
);

defineOptions({
    inheritAttrs: false,
});

defineSlots<{
    lead?: (scope: { option: SelectChoice<Value> }) => unknown;
}>();

const emit = defineEmits<{
    search: [words: string];
}>();

const value = defineModel<Value | null>({ default: null });

const SEARCH_FROM = 8;
const SEARCH_DELAY_MILLISECONDS = 250;
const FIELD_CLASSES = "w-full rounded-field bg-bg max-sm:h-11 disabled:hover:bg-bg";
const CHIP_CLASSES = "h-7 rounded-button px-2.5 text-field pointer-coarse:h-11 pointer-coarse:text-empty";

const SIZE_CLASSES = {
    normal: `select-button ${FIELD_CLASSES}`,
    small: `h-6.5 px-2.5 text-small ${FIELD_CLASSES}`,
    chip: `${CHIP_CLASSES} bg-sel`,
    bare: `${CHIP_CLASSES} border-transparent! bg-transparent px-2!`,
} as const;

const LIST_ID = `select-${useId()}`;

// ----------[ State ]----------

const isOpen = ref(false);
const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const search = useTemplateRef<InstanceType<typeof SearchField>>("search");
const activeId = ref<string | null>(null);
const isKeyed = ref(false);
const words = ref("");
const remembered = shallowRef<SelectChoice<Value>>();

// ----------[ Composables ]----------

const dialog = useDialog();

// ----------[ Computed ]----------

const offered = computed(() => props.options.find((option) => option.value === value.value));
const selected = computed(() => offered.value ?? rememberedChoice());
const isChip = computed(() => props.size === "chip" || props.size === "bare");
const isNothingChosen = computed(() => selected.value === undefined || (selected.value.value === "" && !isChip.value));
const isSearchable = computed(() => props.searchesServer || props.options.length > SEARCH_FROM);
const hasLines = computed(() => props.options.some((option) => Boolean(option.note)));
const chosen = computed(() => (isNothingChosen.value ? undefined : selected.value));
const closedIcon = computed(() => chosen.value?.icon ?? null);
const closedLine = computed(closedLineOf);

const shown = computed(() => {
    const query = words.value.trim().toLowerCase();

    if (query === "" || props.searchesServer) {
        return props.options;
    }

    return props.options.filter((option) => searchedText(option).includes(query));
});

// ----------[ Watchers ]----------

watch(offered, remember, { immediate: true });

// ----------[ Methods ]----------

function remember(option: SelectChoice<Value> | undefined): void {
    if (option) remembered.value = option;
}

function rememberedChoice(): SelectChoice<Value> | undefined {
    return remembered.value?.value === value.value ? remembered.value : undefined;
}

function askServer(typed: string): void {
    emit("search", typed);
}

function closedLineOf(): string | null {
    if (props.hidesLine) {
        return null;
    }

    return chosen.value?.note ?? null;
}

function searchedText(option: SelectChoice<Value>): string {
    return `${option.label} ${option.note ?? ""}`.toLowerCase();
}

function optionId(option: { value: Value }): string {
    return optionIdIn(LIST_ID, props.options, option.value);
}

function toggleFromButton(): void {
    if (isOpen.value) {
        popover.value?.dismiss();

        return;
    }

    isKeyed.value = false;
    isOpen.value = true;
}

function startList(): void {
    activeId.value = selected.value === undefined ? null : optionId(selected.value);

    if (isSearchable.value) {
        search.value?.focus();
    }
}

function forgetSearch(): void {
    if (props.searchesServer && words.value !== "") askServer("");

    words.value = "";
}

function choose(option: SelectChoice<Value>): void {
    if (option.disabled) {
        return;
    }

    if (option.dialog) dialog.open(option.dialog, { title: option.label });
    else value.value = option.value;

    popover.value?.close();
}

function point(option: SelectChoice<Value>): void {
    if (option.disabled) {
        return;
    }

    isKeyed.value = false;
    activeId.value = optionId(option);
}

function moveByKeys(step: 1 | -1): void {
    isKeyed.value = true;
    list.value?.moveActive(step);
}

function passOrOpen(event: KeyboardEvent): void {
    isKeyed.value = true;

    if (isOpen.value) {
        list.value?.controlKeys(event);

        return;
    }

    isOpen.value = true;
}
</script>

<template>
    <div class="relative flex min-w-0 flex-col">
        <Popover
            ref="popover"
            v-model:open="isOpen"
            :label="translate('core.frontend.form.select.choices')"
            :align="narrow ? 'right' : 'left'"
            :fits-trigger="narrow"
            :matches-trigger="!narrow && !isChip"
            keeps-focus
            keeps-mounted
            closes-on-scroll
            closes-on-tab
            sheet-on-phone
            @placed="startList"
            @closed="forgetSearch"
        >
            <template #trigger="{ open, panelId }">
                <BaseButton
                    v-bind="$attrs"
                    :disabled="disabled"
                    aria-haspopup="listbox"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    :aria-activedescendant="open ? (activeId ?? undefined) : undefined"
                    :aria-invalid="invalid || undefined"
                    class="flex min-w-0 items-center gap-2 border text-left text-text outline-none transition-colors duration-(--duration-hover) hover:border-border-3 hover:bg-hover focus-visible:border-focus focus-visible:shadow-[inset_0_0_0_1px_var(--focus)] disabled:cursor-default disabled:opacity-45 disabled:hover:border-border-2"
                    :class="[
                        SIZE_CLASSES[size],
                        invalid ? 'border-danger hover:border-danger' : 'border-border-2',
                        { 'border-border-3 bg-hover': open && !invalid },
                    ]"
                    data-select-field
                    @click="toggleFromButton"
                    @keydown.down.prevent="passOrOpen"
                    @keydown.up.prevent="passOrOpen"
                    @keydown.home.prevent="passOrOpen"
                    @keydown.end.prevent="passOrOpen"
                    @keydown.enter.prevent="passOrOpen"
                    @keydown.space.prevent="passOrOpen"
                >
                    <template v-if="chosen"><slot name="lead" :option="chosen" /></template>
                    <template v-if="closedIcon">
                        <Icon :name="closedIcon" :size="14" class="text-text-3" />
                    </template>
                    <span
                        class="shrink truncate"
                        :class="[isNothingChosen ? 'text-text-4' : 'text-text', { 'text-text-2!': size === 'bare' }]"
                        :title="selected?.label ?? placeholder"
                    >
                        {{ selected?.label ?? placeholder }}
                    </span>
                    <span
                        v-if="!isChip"
                        class="min-w-0 flex-1 truncate text-badge text-text-3"
                        :title="closedLine ?? undefined"
                    >
                        {{ closedLine }}
                    </span>
                    <Icon name="caret" :size="14" class="text-text-3" />
                </BaseButton>
            </template>
            <div class="flex max-h-90 flex-col">
                <template v-if="isSearchable">
                    <SearchField
                        ref="search"
                        v-model="words"
                        :label="searchLabel"
                        :placeholder="searchLabel"
                        :controls="LIST_ID"
                        :active-descendant="activeId ?? undefined"
                        :search-delay="searchesServer ? SEARCH_DELAY_MILLISECONDS : undefined"
                        @search="askServer"
                        @move="moveByKeys"
                        @run="list?.chooseActive()"
                    />
                </template>
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    :label="translate('core.frontend.form.select.choices')"
                    class="flex min-h-0 flex-1 flex-col gap-px"
                    data-select-options
                >
                    <template v-for="option in shown" :key="option.value">
                        <SelectOption
                            :id="optionId(option)"
                            :label="option.label"
                            :line="option.note"
                            :icon="option.icon"
                            :tall="hasLines"
                            :quiet="option.value === '' || Boolean(option.dialog)"
                            :opens="Boolean(option.dialog)"
                            :chosen="option.value === value"
                            :active="optionId(option) === activeId"
                            :keyed="isKeyed"
                            :disabled="option.disabled"
                            @point="point(option)"
                            @choose="choose(option)"
                        >
                            <template v-if="$slots.lead" #lead><slot name="lead" :option="option" /></template>
                        </SelectOption>
                    </template>
                    <template v-if="shown.length === 0">
                        <p class="m-0 px-2.5 py-3.5 text-field text-text-3" data-select-no-match>
                            {{ translate("core.frontend.form.select.nothing_matches") }}
                        </p>
                    </template>
                </ListBox>
            </div>
        </Popover>
    </div>
</template>
