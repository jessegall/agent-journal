<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import { computed } from "vue";

/**
 * A boxed list of choices, each a title with a line under it; choosing one gives its key. A filling list takes the
 * whole height of the place it stands in, however few choices it holds, and scrolls inside. While it loads, shimmering
 * rows stand in the place of its choices.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    choices: { key: string; title: string; line: string }[];
    isFilling?: boolean;
    isLoading?: boolean;
}>();

const emit = defineEmits<{
    choose: [key: string];
}>();

const LOADING_WIDTHS = ["w-2/5", "w-3/5", "w-1/3", "w-1/2", "w-2/5"];

// ----------[ Computed ]----------

const shownChoices = computed(() => (props.isLoading ? [] : props.choices));
</script>

<template>
    <ul
        class="m-0 flex w-full list-none flex-col divide-y divide-border overflow-y-auto rounded-card border border-border p-0"
        :class="isFilling ? 'h-full' : 'max-h-80'"
        :aria-busy="isLoading || undefined"
        data-choice-list
    >
        <template v-if="isLoading">
            <template v-for="(width, index) in LOADING_WIDTHS" :key="index">
                <li class="flex flex-col gap-2 px-3 py-3" data-choice-loading>
                    <SkeletonBar :class="width" />
                    <SkeletonBar class="w-1/4" />
                </li>
            </template>
        </template>
        <template v-for="choice in shownChoices" :key="choice.key">
            <li>
                <BaseButton
                    class="flex w-full flex-col items-start px-3 py-2.5 text-left hover:bg-hover"
                    data-choice
                    @click="emit('choose', choice.key)"
                >
                    <span class="text-field text-text">{{ choice.title }}</span>
                    <span class="text-small text-text-3">{{ choice.line }}</span>
                </BaseButton>
            </li>
        </template>
    </ul>
</template>
