<script setup lang="ts">
import { computed, inject, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The last line of the list to choose from: a new tag with the words that were typed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    words: string;
}>();

const emit = defineEmits<{
    choose: [];
}>();

// ----------[ Composables ]----------

const activeId = inject(listBoxActiveKey, ref(null));

// ----------[ Computed ]----------

const isActive = computed(() => activeId.value === props.id);
</script>

<template>
    <BaseButton
        :id="id"
        role="option"
        tabindex="-1"
        :aria-selected="isActive"
        class="flex min-h-8.5 w-full items-center gap-2 rounded-field px-2 text-left text-field hover:bg-hover pointer-coarse:min-h-11"
        :class="{ 'bg-sel hover:bg-sel': isActive }"
        data-create-tag
        @click="emit('choose')"
    >
        <span class="grid size-3.5 flex-none place-items-center text-text-3"><Icon name="plus" :size="12" /></span>
        <span class="min-w-0 truncate">{{ translate("tags.frontend.picker.create", { words }) }}</span>
    </BaseButton>
</template>
