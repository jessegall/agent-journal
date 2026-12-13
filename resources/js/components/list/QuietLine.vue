<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import BaseButton from "@components/button/BaseButton.vue";

/**
 * One quiet line of an icon and a few words between messages or records, such as what somebody did, which opens more of it.
 * The slot stands after the words, such as a detail or a count.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName | null;
    text: string;
}>();
</script>

<template>
    <BaseButton
        class="inline-flex w-fit items-center gap-1.75 self-start rounded-sm text-left text-badge text-text-3 hover:text-text-2 focus-visible:outline-2 focus-visible:outline-focus"
        data-quiet-line
    >
        <template v-if="icon">
            <Icon :name="icon" :size="14" class="shrink-0" />
        </template>
        <span class="min-w-0">{{ text }}</span>
        <slot />
    </BaseButton>
</template>
