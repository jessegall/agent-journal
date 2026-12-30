<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import ProjectPlaceFacts from "./ProjectPlaceFacts.vue";
import ProjectPlaceMoves from "./ProjectPlaceMoves.vue";
import type { ProjectPlaceData } from "@generated/types/projects";

/**
 * One place the files of a project are in, with a line down to the next one and what goes between the two on it. A place
 * without files has a dashed frame.
 */

// ----------[ Setup ]----------

defineProps<{
    place: ProjectPlaceData;
    isLast: boolean;
}>();
</script>

<template>
    <li class="relative flex gap-3" :data-project-place="place.key">
        <template v-if="!isLast">
            <span class="absolute top-9 bottom-1 left-4 w-px bg-border-3" aria-hidden="true" />
        </template>
        <span
            class="picture-tile grid size-8 flex-none place-items-center rounded-field border border-border-2 bg-bg"
            :class="place.isEmpty ? 'border-dashed text-text-3' : 'text-text-2'"
        >
            <Icon :name="place.icon" :size="16" />
        </span>
        <div class="min-w-0 flex-1 text-body">
            <div class="flex flex-wrap items-start gap-x-3 gap-y-2">
                <ProjectPlaceFacts :place="place" />
                <template v-if="place.actions.length > 0">
                    <div class="flex flex-none flex-wrap gap-1">
                        <template v-for="action in place.actions" :key="action.label">
                            <PageActionButton :action="action" size="touch" />
                        </template>
                    </div>
                </template>
            </div>
            <template v-if="!isLast">
                <ProjectPlaceMoves :moves="place.moves" />
            </template>
        </div>
    </li>
</template>
