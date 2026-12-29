<script setup lang="ts">
import ActionCard from "@components/list/ActionCard.vue";
import ArrowCard from "@components/list/ArrowCard.vue";
import { stepHeadingSize } from "@/composables/stepHeading";
import type { SetupOptionData } from "@generated/types/core";

/**
 * The ways on from a setup step or a dialog, each a card.
 */

// ----------[ Setup ]----------

defineProps<{
    options: SetupOptionData[];
    label: string;
}>();

const emit = defineEmits<{
    choose: [option: SetupOptionData];
}>();

const IS_IN_DIALOG = stepHeadingSize() === "dialog";
const CARD = IS_IN_DIALOG ? ArrowCard : ActionCard;
const SPACING = IS_IN_DIALOG ? "-mx-2 self-stretch" : "w-full gap-2.5";
</script>

<template>
    <nav
        class="flex flex-col"
        :class="SPACING"
        :aria-label="label"
        data-setup-options
    >
        <template v-for="option in options" :key="option.choice">
            <component
                :is="CARD"
                :icon="option.icon"
                :title="option.title"
                :line="option.line"
                :data-setup-option="option.choice"
                @click="emit('choose', option)"
            />
        </template>
    </nav>
</template>
