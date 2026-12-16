<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * A boxed list of choices, each a title with a line under it; choosing one gives its key. A filling list takes the
 * whole height of the place it stands in, however few choices it holds, and scrolls inside.
 */

// ----------[ Setup ]----------

defineProps<{
    choices: { key: string; title: string; line: string }[];
    isFilling?: boolean;
}>();

const emit = defineEmits<{
    choose: [key: string];
}>();
</script>

<template>
    <ul
        class="m-0 flex w-full list-none flex-col divide-y divide-border overflow-y-auto rounded-card border border-border p-0"
        :class="isFilling ? 'h-full' : 'max-h-80'"
        data-choice-list
    >
        <template v-for="choice in choices" :key="choice.key">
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
