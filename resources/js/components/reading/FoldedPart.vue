<script setup lang="ts">
import { ref, useId } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import Icon from "@components/icon/Icon.vue";
import ReadingBlock from "@components/reading/ReadingBlock.vue";
import type { ReadingFoldData } from "@/generated/types/core";

/**
 * A part of the text that is folded away under a line, such as what only some readers need.
 */

// ----------[ Setup ]----------

defineProps<{
    fold: ReadingFoldData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const PART_ID = useId();
</script>

<template>
    <div class="rounded-card border border-border-2" data-folded-part>
        <BaseButton
            class="flex min-h-12 w-full items-center gap-3 rounded-card px-4.5 py-3 text-left text-[15px] text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :aria-expanded="isOpen"
            :aria-controls="PART_ID"
            @click="isOpen = !isOpen"
        >
            <span class="min-w-0 flex-1">{{ fold.label }}</span>
            <Icon
                name="chevron"
                :size="12"
                class="text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            />
        </BaseButton>
        <FoldRegion :id="PART_ID" :is-open="isOpen">
            <div class="reading-part px-4.5 pt-1 pb-4.5">
                <template v-for="(block, index) in fold.blocks" :key="index">
                    <ReadingBlock :block="block" />
                </template>
            </div>
        </FoldRegion>
    </div>
</template>
