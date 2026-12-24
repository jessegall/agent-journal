<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginCheckData } from "@generated/types/plugins";

/**
 * One check of a release with the files it reads.
 */

// ----------[ Setup ]----------

defineProps<{
    check: PluginCheckData;
}>();
</script>

<template>
    <SectionLine icon="tick" :name="check.id">
        <template #under>
            <span class="mt-1 flex flex-wrap gap-1">
                <template v-for="path in check.paths" :key="path">
                    <Chip variant="filled" class="font-mono">{{ path }}</Chip>
                </template>
            </span>
        </template>
    </SectionLine>
</template>
