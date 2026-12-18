<script setup lang="ts">
import SegmentedControl from "@components/tabs/SegmentedControl.vue";

/**
 * Whether a new chat works in the project's own folder or in a separate copy of it.
 */

// ----------[ Types ]----------

type FolderItem = {
    value: string;
    label: string;
    disabled?: boolean;
    hint?: string;
};

// ----------[ Setup ]----------

defineProps<{
    label: string;
    items: FolderItem[];
    disabled: boolean;
}>();

const folder = defineModel<string>({ required: true });
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-3 py-2"
        data-new-chat-item="folder"
    >
        <span class="text-small text-text-3">{{ label }}</span>
        <SegmentedControl v-model="folder" data-new-chat-folder :label="label" :items="items" :disabled="disabled" />
    </div>
</template>
