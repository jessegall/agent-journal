<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import type { DockerFolderData } from "@generated/types/projects";

/**
 * One folder of a project as its Docker shows it: the folder, whether its Docker runs, and its last use.
 */

// ----------[ Setup ]----------

defineProps<{
    folder: DockerFolderData;
}>();
</script>

<template>
    <section class="flex flex-col gap-2">
        <h3 class="text-field font-medium text-text-1" v-text="folder.heading" />
        <FactList fixed-terms>
            <FactItem :term="folder.stateLabel">{{ folder.state }}</FactItem>
            <FactItem :term="folder.lastUsedLabel">{{ folder.lastUsed }}</FactItem>
        </FactList>
    </section>
</template>
