<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import PluginFolderGroup from "./PluginFolderGroup.vue";

/**
 * A list of folders while the plugin looks for them.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count: number;
}>();
</script>

<template>
    <PluginFolderGroup :title="title" aria-busy="true" data-plugin-folders-looking>
        <template v-for="place in count" :key="place">
            <li class="flex min-h-11.5 items-center border-t border-line"><SkeletonBar class="w-32" /></li>
        </template>
    </PluginFolderGroup>
</template>
