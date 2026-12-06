<script setup lang="ts">
import { computed, defineAsyncComponent } from "vue";
import { panelContentOf } from "@components/display/panelContents";

/**
 * The content a side panel, or the split beside the page, shows for a record; its Close asks the owner, through close.
 */
const props = defineProps<{ recordType: string; recordKey: string }>();
const emit = defineEmits<{ close: [] }>();


const content = computed(() => {
    const loader = panelContentOf(props.recordType);

    return loader === null ? null : defineAsyncComponent(loader);
});
</script>

<template>
    <template v-if="content">
        <component :is="content" :record-key="recordKey" @close="emit('close')" />
    </template>
    <template v-else>
        <p class="p-4 text-text-2">This cannot be shown here.</p>
    </template>
</template>
