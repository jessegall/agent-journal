<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ToolkitPickData } from "@generated/types/toolkits";

/**
 * A tool or toolkit that can go in the toolkit, with where it comes from; choosing it puts it in.
 */

// ----------[ Setup ]----------

defineProps<{
    pick: ToolkitPickData;
}>();

const emit = defineEmits<{
    add: [];
}>();
</script>

<template>
    <BaseButton
        class="group/pick flex min-h-10 w-full items-center gap-2.5 py-1.5 pr-3 pl-4 text-left hover:bg-hover focus-visible:bg-hover focus-visible:outline-none"
        :aria-label="translate('toolkits.frontend.editor.add_named', { name: pick.name })"
        :data-pick="pick.pin"
        @click="emit('add')"
    >
        <span class="flex min-w-0 flex-1 items-baseline gap-2.5">
            <span class="font-medium text-text">{{ pick.name }}</span>
            <span class="truncate font-mono text-small text-text-3">{{ pick.source }}</span>
        </span>
        <span
            class="grid size-6.5 place-items-center rounded-button text-text-3 group-hover/pick:bg-hover group-hover/pick:text-text"
        >
            <Icon name="plus" :size="14" />
        </span>
    </BaseButton>
</template>
