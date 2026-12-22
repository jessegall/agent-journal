<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useFoldedText } from "@shared/useFoldedText";

/** Text that opens from its folded form with a labelled chevron. */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        text: string;
        foldedClass: string;
        contentClass?: string;
        buttonClass?: string;
        contentTag?: "div" | "p";
        contentAttributes?: Record<string, string>;
        buttonAttributes?: Record<string, string>;
        icon?: "caret" | "chevron-down";
        iconAfter?: boolean;
        minimumHidden?: number;
    }>(),
    {
        contentTag: "div",
        icon: "chevron-down",
        minimumHidden: 1,
    },
);

// ----------[ State ]----------

const isOpen = ref(false);
const content = useTemplateRef<HTMLElement>("content");

// ----------[ Composables ]----------

const { lines, isLong } = useFoldedText(content, () => props.text, props.foldedClass, props.minimumHidden);
</script>

<template>
    <div>
        <component
            :is="contentTag"
            ref="content"
            :class="[contentClass, { [foldedClass]: isLong && !isOpen }]"
            v-bind="contentAttributes"
            @focusin="isOpen = true"
        >
            <slot />
        </component>
        <BaseButton
            v-if="isLong"
            :class="buttonClass"
            :aria-expanded="isOpen"
            v-bind="buttonAttributes"
            @click="isOpen = !isOpen"
        >
            <Icon v-if="!iconAfter" :name="icon" :size="12" :class="{ 'rotate-180': isOpen }" />
            <slot name="label" :open="isOpen" :lines="lines" />
            <Icon v-if="iconAfter" :name="icon" :size="12" :class="{ 'rotate-180': isOpen }" />
        </BaseButton>
    </div>
</template>
