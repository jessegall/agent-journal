<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
import type { ExtensionLookData } from "@/generated/types/core";

/**
 * The screenshots of an extension: one as wide as its place, more in a row that runs off the right edge; a press opens
 * one large.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    look: ExtensionLookData;
}>();

// ----------[ State ]----------

const opened = ref<number | null>(null);

// ----------[ Computed ]----------

const picture = computed(() => (opened.value === null ? null : props.look.pictures[opened.value]));
const isAlone = computed(() => props.look.pictures.length === 1);

// ----------[ Methods ]----------

function step(by: number): void {
    const count = props.look.pictures.length;

    opened.value = ((opened.value ?? 0) + by + count) % count;
}
</script>

<template>
    <div
        class="flex min-w-0 gap-3"
        :class="isAlone ? '' : '-mr-settings -ml-5 overflow-x-auto pr-settings @2xl/page:-ml-16 @2xl/page:pl-16'"
        data-extension-pictures
    >
        <template v-for="(each, position) in look.pictures" :key="each.src">
            <figure class="m-0 min-w-0" :class="isAlone ? 'w-full' : 'w-72 flex-none @2xl/page:w-75'">
                <BaseButton class="block w-full" :aria-label="each.label" @click="opened = position">
                    <img
                        :src="each.src"
                        :width="each.width"
                        :height="each.height"
                        :alt="each.label"
                        loading="lazy"
                        class="block aspect-8/5 h-auto w-full rounded-card border border-border-2 object-cover object-top"
                    />
                </BaseButton>
                <template v-if="each.caption">
                    <figcaption class="mt-2 text-field text-text-3">{{ each.caption }}</figcaption>
                </template>
            </figure>
        </template>
    </div>
    <template v-if="picture">
        <Dialog open size="lg" :title="picture.label" header @close="opened = null">
            <template #header>
                <div class="flex items-center gap-2" data-extension-viewer>
                    <DialogTitle>{{ picture.label }}</DialogTitle>
                    <template v-if="!isAlone">
                        <span class="text-field text-text-3">{{ picture.place }}</span>
                        <span class="ml-auto flex">
                            <IconButton icon="back" :label="look.previousLabel" size="sm" @click="step(-1)" />
                            <IconButton icon="arrow" :label="look.nextLabel" size="sm" @click="step(1)" />
                        </span>
                    </template>
                </div>
            </template>
            <img
                :src="picture.src"
                :width="picture.width"
                :height="picture.height"
                :alt="picture.label"
                class="block h-auto max-h-[70vh] w-full object-contain"
            />
        </Dialog>
    </template>
</template>
