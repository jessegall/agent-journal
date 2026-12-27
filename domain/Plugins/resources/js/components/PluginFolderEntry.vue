<script setup lang="ts">
import { computed, nextTick, onMounted, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import type { FolderList } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { useFolderOffers } from "../composables/folderOffers";
import type { SaveAnswer } from "../composables/projectSaves";
import PluginFolderNote from "./PluginFolderNote.vue";
import PluginFolderOffers from "./PluginFolderOffers.vue";

/**
 * The field that adds a folder or pattern to a list, with what fits the words under it. Enter adds the chosen one, a
 * refusal stands under the field, and the field stays open for the next one until Escape or its cross.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    side: FolderList;
    listName: string;
    label: string;
}>();

const emit = defineEmits<{
    add: [pattern: string, answer: SaveAnswer];
    close: [];
}>();

const MOST_ON_PHONE = 5;
const OUTSIDE = /^(\/|~|[a-z]:)|(^|\/)\.\.(\/|$)/i;

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Input>>("field");
const box = useTemplateRef<HTMLElement>("box");
const list = useTemplateRef<InstanceType<typeof PluginFolderOffers>>("list");
const words = ref("");
const activeId = ref<string | null>(null);
const refusal = ref<string | null>(null);
const isSaving = ref(false);
const isQuiet = ref(false);
const isEntered = ref(false);

// ----------[ Composables ]----------

const OFFERS_ID = useId();
const isPhone = useMediaMatch(PHONE_WIDTH);
const { offers, isLoading, isRead } = useFolderOffers(() => props.side, words);

// ----------[ Computed ]----------

const typed = computed(() => words.value.trim());

const fault = computed(() => {
    if (refusal.value !== null) return refusal.value;

    return OUTSIDE.test(typed.value) ? translate("plugins.frontend.plugin_folder_entry.outside") : null;
});

const shownOffers = computed(() => (isPhone.value ? offers.value.slice(0, MOST_ON_PHONE) : offers.value));
const isListShown = computed(() => !isQuiet.value && fault.value === null && offers.value.length > 0);
const hasNone = computed(() => isRead.value && typed.value !== "" && offers.value.length === 0);
const isNoteShown = computed(() => fault.value !== null || hasNone.value);

// ----------[ Watchers ]----------

watch(words, startAgain);
watch(isLoading, chooseOnceRead);

// ----------[ Lifecycle ]----------

onMounted(() => {
    field.value?.focus();

    if (isPhone.value) box.value?.scrollIntoView({ block: "start" });
});

// ----------[ Methods ]----------

function startAgain(): void {
    activeId.value = null;
    refusal.value = null;
    isEntered.value = false;

    if (typed.value !== "") isQuiet.value = false;
}

function press(event: KeyboardEvent): void {
    if (event.key === "Escape") {
        event.stopPropagation();
        emit("close");
    }

    if (["ArrowDown", "ArrowUp"].includes(event.key)) list.value?.controlKeys(event);

    if (event.key !== "Enter") return;

    event.preventDefault();
    choose();
}

function choose(): void {
    if (fault.value !== null) return;

    if (isLoading.value) {
        isEntered.value = typed.value !== "";

        return;
    }

    if (isListShown.value) list.value?.chooseActive();
    else if (typed.value !== "") give(typed.value);
}

async function chooseOnceRead(): Promise<void> {
    if (isLoading.value || !isEntered.value) return;

    isEntered.value = false;
    await nextTick();
    choose();
}

function give(pattern: string): void {
    if (isSaving.value) return;

    isSaving.value = true;

    emit("add", pattern, {
        take: () => {
            isSaving.value = false;
            isQuiet.value = true;
            words.value = "";
        },
        fail: () => (isSaving.value = false),
        refuse: (reason) => (refusal.value = reason),
    });
}
</script>

<template>
    <div
        ref="box"
        class="relative ml-auto flex min-w-0 flex-[0_1_332px] scroll-mt-4 items-center max-[760px]:static max-[760px]:flex-[1_1_0]"
        data-plugin-folder-entry
    >
        <Input
            ref="field"
            v-model="words"
            class="w-full font-mono text-small placeholder:font-sans placeholder:text-field aria-invalid:outline-danger max-[760px]:h-11 max-[760px]:text-[16px] max-[760px]:placeholder:text-[16px]"
            role="combobox"
            autocomplete="off"
            spellcheck="false"
            :placeholder="translate('plugins.frontend.plugin_folder_entry.placeholder')"
            :aria-label="label"
            :aria-expanded="isListShown"
            :aria-controls="OFFERS_ID"
            :aria-activedescendant="isListShown ? (activeId ?? undefined) : undefined"
            :invalid="fault !== null"
            @keydown="press"
        />
        <template v-if="isListShown || isNoteShown">
            <div
                class="absolute inset-x-0 top-[calc(100%+6px)] z-(--z-menu) rounded-menu border border-border-2 bg-raised p-1.5 shadow-pop max-[760px]:top-[calc(100%+2px)]"
                @mousedown.prevent
            >
                <template v-if="isListShown">
                    <PluginFolderOffers
                        :id="OFFERS_ID"
                        ref="list"
                        v-model:active-id="activeId"
                        :label="translate('plugins.frontend.plugin_folder_entry.offers', { list: listName })"
                        :list-name="listName"
                        :offers="shownOffers"
                        @choose="give"
                    />
                </template>
                <template v-else>
                    <PluginFolderNote :fault="fault" />
                </template>
            </div>
        </template>
    </div>
    <IconButton
        icon="close"
        size="lg"
        :icon-size="14"
        class="-mr-1.75 text-text-4! hover:text-text! max-[760px]:-mr-3.75 max-[760px]:size-11!"
        :label="translate('core.frontend.words.cancel')"
        @click="emit('close')"
    />
</template>
