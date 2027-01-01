<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import ImagePreview from "@components/reader/ImagePreview.vue";
import { translate } from "@shared/translate";
import { isTall } from "./tall";
import type { ShownCardData } from "@generated/types/questions";

/**
 * A picture of a question on the whole screen, with the ones before and after it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pictures: readonly ShownCardData[];
}>();

const index = defineModel<number | null>({ required: true });

// ----------[ Computed ]----------

const picture = computed(() => (index.value === null ? null : props.pictures[index.value]));

// ----------[ Methods ]----------

function step(by: number): void {
    if (index.value === null) return;

    index.value = (index.value + by + props.pictures.length) % props.pictures.length;
}
</script>

<template>
    <DialogRoot :open="picture !== null" @close="index = null">
        <div
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            class="absolute inset-0 mt-0! flex flex-col bg-bg outline-none"
            :aria-label="picture?.name"
            data-picture-window
            @keydown.left="step(-1)"
            @keydown.right="step(1)"
        >
            <header class="flex flex-none items-center gap-1 border-b border-line px-4 py-2">
                <span class="min-w-0 flex-1 truncate text-body text-text">{{ picture?.name }}</span>
                <template v-if="pictures.length > 1">
                    <IconButton
                        icon="chevron-back"
                        :label="translate('core.frontend.list.pager.previous')"
                        @click="step(-1)"
                    />
                    <IconButton icon="chevron" :label="translate('core.frontend.list.pager.next')" @click="step(1)" />
                </template>
                <IconButton icon="close" :label="translate('core.frontend.words.close')" @click="index = null" />
            </header>
            <template v-if="picture?.href">
                <ImagePreview
                    :key="picture.href"
                    class="min-h-0 flex-1"
                    :src="picture.href"
                    :name="picture.name"
                    :starts-at-actual-size="isTall(picture)"
                />
            </template>
        </div>
    </DialogRoot>
</template>
