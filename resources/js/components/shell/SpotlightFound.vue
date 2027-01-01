<script setup lang="ts">
import type { IconName } from "@components/icon/Icon.vue";
import FoundText from "@components/list/FoundText.vue";
import type { SearchFoundData } from "@/generated/types/core";

/** One text the Spotlight found inside a record, as a line of its list. */

// ----------[ Setup ]----------

defineProps<{
    id: string;
    found: SearchFoundData;
    isActive: boolean;
    mark?: string;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();
</script>

<template>
    <div
        :id="id"
        role="option"
        :aria-selected="isActive"
        :data-context-menu="mark"
        class="flex flex-none cursor-default rounded-control px-3 py-2 max-sm:py-2.5"
        :class="{ 'bg-sel': isActive }"
        data-spotlight-item
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        <FoundText
            :writer="found.writer?.name ?? null"
            :mark="found.writer?.mark ?? null"
            :place="found.place"
            :place-icon="(found.placeIcon as IconName | null) ?? null"
            :at="found.writtenAt"
            :sentence="found.sentence"
            :words="found.words"
        />
    </div>
</template>
