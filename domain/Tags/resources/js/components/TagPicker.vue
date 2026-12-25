<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuSearchField from "@components/menu/MenuSearchField.vue";
import Popover from "@components/menu/Popover.vue";
import type { TagChoiceData, TagLineData } from "@generated/types/tags";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { closeNamesOf, foundTags, keyOf } from "../tagNames";
import TagChoice from "./TagChoice.vue";

/**
 * The button that opens the tags to put on a record: those it has ticked first, then the most used. The words typed find
 * any other or make a new one. Each choice is saved at once and the list stays open for the next.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    part: TagLineData;
}>();

const LIST_ID = `tags-${useId()}`;

/** What holds the tags of a record: its reader beside a list or beside a chat, or the line under the title of a text. */
const CHANGED = ["reader", "record", "titleAdditions"];

// ----------[ State ]----------

const open = ref(false);
const words = ref("");
const activeId = ref<string | null>(null);
const refusal = ref("");
const waiting = ref<Record<string, boolean>>({});
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");

// ----------[ Composables ]----------

const page = usePage<{ tagChoices?: TagChoiceData[] }>();

// ----------[ Computed ]----------

const typed = computed(() => words.value.trim());
const choices = computed(() => page.props.tagChoices);
const tickedIds = computed(() => props.part.tags.map((tag) => tag.id));

const shown = computed(() => foundTags(choices.value ?? [], tickedIds.value, typed.value));

const isNew = computed(
    () => keyOf(typed.value) !== "" && !(choices.value ?? []).some((tag) => keyOf(tag.name) === keyOf(typed.value)),
);

const closeNames = computed(() => (isNew.value ? closeNamesOf(typed.value) : []));

// ----------[ Watchers ]----------

watch(open, (isOpen) => {
    words.value = "";
    refusal.value = "";
    if (isOpen) reloadProps({ only: ["tagChoices"], showProgress: false });
});

watch(typed, () => (activeId.value = null));

// ----------[ Methods ]----------

function isTicked(tag: TagChoiceData): boolean {
    return waiting.value[tag.id] ?? tickedIds.value.includes(tag.id);
}

function toggle(tag: TagChoiceData): void {
    const link = props.part.tags.find((one) => one.id === tag.id);

    if (link) return save(tag.id, false, link.removeHref, {});

    save(tag.id, true, props.part.addHref, { records: [props.part.record], name: tag.name });
}

function create(): void {
    save(keyOf(typed.value), true, props.part.addHref, { records: [props.part.record], name: typed.value });
    words.value = "";
}

function save(id: string, isWanted: boolean, href: string, data: { records?: string[]; name?: string }): void {
    if (id in waiting.value) return;

    refusal.value = "";
    waiting.value = { ...waiting.value, [id]: isWanted };

    router.post(href, data, {
        only: CHANGED,
        async: true,
        preserveScroll: true,
        preserveState: true,
        showProgress: false,
        onSuccess: readChoices,
        onError: (errors) => (refusal.value = Object.values(errors)[0] ?? ""),
        onHttpException: failed,
        onNetworkError: failed,
        onFinish: () => {
            const { [id]: _done, ...others } = waiting.value;

            waiting.value = others;
        },
    });
}

function readChoices(): void {
    reloadProps({ only: ["tagChoices"], showProgress: false });
}

function failed(): false {
    refusal.value = translate("core.frontend.editor.not_saved");

    return false;
}
</script>

<template>
    <Popover
        v-model:open="open"
        :label="translate('tags.frontend.picker.title')"
        :width="310"
        sheet-on-phone
        closes-on-tab
    >
        <template #trigger="{ toggle: toggleOpen, panelId }">
            <BaseButton
                aria-haspopup="dialog"
                :aria-expanded="open"
                :aria-controls="panelId"
                :aria-label="translate('tags.frontend.line.add_label')"
                class="inline-flex h-5.5 items-center gap-1 rounded-control px-1.5 text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-chip aria-expanded:text-text pointer-coarse:h-8 pointer-coarse:px-2.5"
                data-add-tag
                @click="toggleOpen"
            >
                <Icon name="plus" :size="12" />
                {{ translate("tags.frontend.line.add") }}
            </BaseButton>
        </template>
        <div class="flex flex-col p-1.5" data-tag-picker>
            <h3 class="px-2 pt-1.5 pb-2 text-field font-semibold">{{ translate("tags.frontend.picker.title") }}</h3>
            <div class="rounded-field border border-border-2">
                <MenuSearchField
                    v-model="words"
                    :label="translate('tags.frontend.picker.search')"
                    autofocus
                    maxlength="40"
                    :aria-controls="LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    @keydown="list?.controlKeys($event)"
                />
            </div>
            <template v-if="refusal">
                <p class="px-2 pt-2 text-small text-danger" role="alert" data-tag-refusal>{{ refusal }}</p>
            </template>
            <template v-if="choices === undefined">
                <MenuLoadingItems class="pt-1.5" :label="translate('tags.frontend.picker.title')" />
            </template>
            <template v-else>
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    class="max-h-80 overflow-y-auto pt-1.5 max-[760px]:max-h-[60dvh]"
                    :label="translate('tags.frontend.picker.title')"
                    aria-multiselectable="true"
                >
                    <template v-for="tag in shown" :key="tag.id">
                        <TagChoice
                            :id="`${LIST_ID}-${tag.id}`"
                            :tag="tag"
                            :words="typed"
                            :is-ticked="isTicked(tag)"
                            :is-close="closeNames.includes(keyOf(tag.name))"
                            @choose="toggle(tag)"
                        />
                    </template>
                    <template v-if="isNew">
                        <BaseButton
                            :id="`${LIST_ID}-new`"
                            role="option"
                            tabindex="-1"
                            :aria-selected="activeId === `${LIST_ID}-new`"
                            class="flex min-h-8.5 w-full items-center gap-2 rounded-field px-2 text-left text-field hover:bg-hover pointer-coarse:min-h-11"
                            :class="{ 'bg-sel hover:bg-sel': activeId === `${LIST_ID}-new` }"
                            data-create-tag
                            @click="create"
                        >
                            <span class="grid size-3.5 flex-none place-items-center text-text-3">
                                <Icon name="plus" :size="12" />
                            </span>
                            <span class="min-w-0 truncate">
                                {{ translate("tags.frontend.picker.create", { words: typed }) }}
                            </span>
                        </BaseButton>
                    </template>
                    <template v-else-if="shown.length === 0">
                        <p class="px-2 py-1.5 text-small text-text-3">{{ translate("tags.frontend.picker.none") }}</p>
                    </template>
                </ListBox>
            </template>
        </div>
    </Popover>
</template>
