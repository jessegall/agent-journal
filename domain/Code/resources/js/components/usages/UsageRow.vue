<script setup lang="ts">
import { computed } from "vue";
import type { ProjectUsageData } from "@generated/types/projects";
import { nameOf } from "../../fileTree";
import { partsBetween } from "../../searchMarks";

/**
 * One place where a name is declared or used: its file, its line, the code with the name marked and what it does there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    row: ProjectUsageData;
    does: string;
    isActive: boolean;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();

// ----------[ Computed ]----------

const parts = computed(() => partsBetween(props.row.text, props.row.marks));
</script>

<template>
    <div
        :id="id"
        role="option"
        :aria-selected="isActive"
        class="flex h-7 flex-none cursor-default items-center gap-3 rounded-control px-2 pointer-coarse:h-11"
        :class="{ 'bg-sel': isActive }"
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        <span class="w-36 flex-none truncate text-small max-[759px]:w-24">{{ nameOf(row.path) }}</span>
        <span class="w-8 flex-none text-right text-small text-text-3">{{ row.line }}</span>
        <span class="min-w-0 flex-1 truncate font-mono text-small">
            <template v-for="(part, index) in parts" :key="index">
                <span :class="{ 'bg-sel font-semibold': part.isFound }">{{ part.text }}</span>
            </template>
        </span>
        <span class="flex-none text-small text-text-3">{{ does }}</span>
    </div>
</template>
