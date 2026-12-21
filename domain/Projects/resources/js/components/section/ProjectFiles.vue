<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ProjectPlace from "./ProjectPlace.vue";
import ProjectRow from "./ProjectRow.vue";
import type { ProjectFilesData } from "@generated/types/projects";

/**
 * The files of a project: the places they are in, one under the other on one line, then the earlier files and the separate
 * copies that are kept.
 */

// ----------[ Setup ]----------

defineProps<{
    files: ProjectFilesData;
}>();
</script>

<template>
    <div class="px-6 py-4" data-project-files>
        <TitledSection :title="files.title" :level="3" compact>
            <template #aside><PageActionButton :action="files.action" size="touch" is-quiet /></template>
            <ul class="mt-1">
                <template v-for="(place, index) in files.places" :key="place.key">
                    <ProjectPlace :place="place" :is-last="index === files.places.length - 1" />
                </template>
            </ul>
            <template v-if="files.rows.length > 0">
                <ul class="mt-3 divide-y divide-line border-t border-line pt-1">
                    <template v-for="row in files.rows" :key="row.key"><ProjectRow :row="row" /></template>
                </ul>
            </template>
        </TitledSection>
    </div>
</template>
