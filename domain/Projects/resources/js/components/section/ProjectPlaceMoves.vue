<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ProjectMovesData } from "@generated/types/projects";

/**
 * What goes between one place of a project and the next one; an empty line when nothing does.
 */

// ----------[ Setup ]----------

defineProps<{
    moves?: ProjectMovesData;
}>();
</script>

<template>
    <div class="flex min-h-7 flex-wrap items-center gap-1.5 py-2 pointer-coarse:gap-2" data-project-moves>
        <template v-for="action in moves?.actions" :key="action.label">
            <PageActionButton :action="action" size="touch" />
        </template>
        <template v-if="moves?.line">
            <span class="text-small text-text-3" v-text="moves.line" />
        </template>
    </div>
</template>
