<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import type { PluginCheckData } from "@generated/types/plugins";
import PluginLine from "./PluginLine.vue";

/**
 * One check of a release with the files it reads.
 */

// ----------[ Setup ]----------

defineProps<{
    check: PluginCheckData;
}>();
</script>

<template>
    <PluginLine icon="tick" :name="check.id">
        <template #under>
            <span class="mt-1 flex flex-wrap gap-1">
                <Chip v-for="path in check.paths" :key="path" variant="filled" class="font-mono">{{ path }}</Chip>
            </span>
        </template>
    </PluginLine>
</template>
