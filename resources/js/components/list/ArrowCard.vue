<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import NameBlock from "@components/text/NameBlock.vue";

/**
 * A way on from a step of a dialog: its icon, a title with the line under it, and an arrow at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
    line?: string;
}>();
</script>

<template>
    <BaseButton
        class="flex min-h-13 w-full items-center gap-3 rounded-field px-2 py-2 text-left text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        data-arrow-card
    >
        <IconTile class="size-9"><Icon :name="icon" :size="16" /></IconTile>
        <NameBlock class="flex-1">
            <template #title>{{ title }}</template>
            <template v-if="line" #subline>{{ line }}</template>
        </NameBlock>
        <Icon name="chevron" :size="14" class="flex-none text-text-3" />
    </BaseButton>
</template>
