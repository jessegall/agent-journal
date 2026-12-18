<script setup lang="ts">
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import AddToolkitDialog from "../../../../../Toolkits/resources/js/exports/AddToolkitDialog.vue";
import ImageChangeBar from "./ImageChangeBar.vue";
import ImageProgress from "./ImageProgress.vue";
import ImageSaves from "./ImageSaves.vue";
import ImageBase from "./ImageBase.vue";
import ImageStack from "./ImageStack.vue";
import ToolkitChooser from "../../../../../Toolkits/resources/js/exports/ToolkitChooser.vue";
import ToolkitDragGhost from "../../../../../Toolkits/resources/js/exports/ToolkitDragGhost.vue";
import { pinOf, useImageStack } from "../../../../../Toolkits/resources/js/exports/useImageStack";
import { translate } from "@shared/translate";
import type { ImageData, ImageDraftData, ImageSaveData } from "@/generated/types/profiles";
import type { AddableToolkitsData } from "../../../../../Toolkits/resources/js/exports/types";

/**
 * The image of one profile in two halves: its toolkits on the base with how far its build is and every Save, and the
 * toolkits to add beside it. A change shows at once, the server says what it adds and takes away, and nothing
 * reaches an agent before Save.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    image: ImageData;
    draft?: ImageDraftData;
    addable?: AddableToolkitsData;
}>();

// ----------[ State ]----------

const isSaving = ref(false);
const isAdding = ref(false);

// ----------[ Composables ]----------

const stack = useImageStack();
const page = usePage();

// ----------[ Computed ]----------

const review = computed(() => {
    const isOfNow = props.draft?.chosen.join() === stack.pins.value.join();

    return isOfNow && stack.isChanged.value ? (props.draft ?? null) : null;
});

const shownBlocks = computed(() => {
    const known = new Map((review.value?.blocks ?? props.image.blocks).map((block) => [pinOf(block), block]));

    return stack.blocks.value.map((block) => known.get(pinOf(block)) ?? block);
});

const refusal = computed(() => Object.values(page.props.errors ?? {})[0] ?? "");

const note = computed(() => {
    const order = shownBlocks.value.length > 1 ? translate("toolkits.frontend.image.order") : "";

    return [order, props.image.runningLine].filter(Boolean).join(" ");
});

// ----------[ Watchers ]----------

watch(
    () => props.image,
    (image) => stack.open(image.profileId, image.blocks),
    { immediate: true },
);

watch(() => stack.pins.value.join(), requestReview);

// ----------[ Lifecycle ]----------

onMounted(requestReview);
onBeforeUnmount(stack.close);

// ----------[ Methods ]----------

function requestReview(): void {
    if (!stack.isChanged.value) return;

    router.reload({ only: ["draft"], data: { chosen: stack.pins.value }, preserveUrl: true, preserveErrors: false });
}

function keepOrder(key: string): void {
    nextTick(() => document.querySelector<HTMLElement>(`[data-toolkit-grip="${key}"]`)?.focus());

    if (stack.isChanged.value) return;

    const arrangement = stack.blocks.value.map((block) => block.key);

    useForm({ arrangement }).post(props.image.arrangeHref, {
        only: ["image"],
        preserveScroll: true,
        preserveState: true,
        async: true,
    });
}

function save(): void {
    const chosen = stack.blocks.value.map((block) => `${block.key}@${block.version}`);
    const values = { version: props.image.version, mode: "save", chosen, preview: review.value?.preview ?? "" };

    useForm(values).post(props.image.saveHref, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (isSaving.value = true),
        onFinish: () => (isSaving.value = false),
    });
}

function restoreNumber(number: number): void {
    const kept = props.image.saves.find((save) => save.number === number);

    if (kept) restore(kept);
}

function restore(kept: ImageSaveData): void {
    stack.replace(kept.blocks);
}
</script>

<template>
    <article class="flex h-full min-h-0 flex-col" data-image-reader>
        <RecordHeader
            icon="layers"
            :meta="translate('toolkits.frontend.image.eyebrow')"
            :title="image.name"
            :facts="[]"
            :is-bar="false"
        >
            <template #actions><HeaderActions :actions="image.actions" /></template>
        </RecordHeader>
        <ReaderColumns class="flex-1" side-width="half" is-side-hidden-when-narrow>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <div class="px-6 pt-5 pb-7 @max-2xl:px-3">
                    <template v-if="!stack.isChanged.value">
                        <ImageProgress :image="image" @restore="restoreNumber" />
                    </template>
                    <ImageStack :blocks="shownBlocks" @moved="keepOrder" @add="isAdding = true">
                        <ImageBase :line="image.baseLine" :commands="image.baseCommands" />
                    </ImageStack>
                    <template v-if="note">
                        <p class="mt-2 text-small text-text-3" data-image-note>{{ note }}</p>
                    </template>
                </div>
                <template v-if="image.saves.length > 0">
                    <ImageSaves :saves="image.saves" @restore="restore" />
                </template>
            </div>
            <template v-if="addable" #facts>
                <ToolkitChooser :addable="addable" />
            </template>
        </ReaderColumns>
        <template v-if="stack.isChanged.value">
            <ImageChangeBar
                :draft="review"
                :refusal="refusal"
                :is-saving="isSaving"
                @discard="stack.reset"
                @save="save"
            />
        </template>
        <ToolkitDragGhost />
        <template v-if="isAdding">
            <AddToolkitDialog :addable="addable" @close="isAdding = false" />
        </template>
    </article>
</template>
