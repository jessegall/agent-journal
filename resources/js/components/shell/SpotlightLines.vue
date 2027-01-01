<script setup lang="ts">
import SpotlightFound from "@components/shell/SpotlightFound.vue";
import SpotlightItem from "@components/shell/SpotlightItem.vue";
import type { SpotlightRow } from "@/composables/useSpotlightRows";

/** The rows of the Spotlight's list: a found text with who wrote it, any other row as one line. */

// ----------[ Setup ]----------

defineProps<{
    rows: readonly SpotlightRow[];
    activeId: string | null;
    idPrefix: string;
    typed: string;
}>();

const emit = defineEmits<{
    hover: [id: string];
}>();
</script>

<template>
    <template v-for="(row, index) in rows" :key="`${index}-${row.name}`">
        <SpotlightFound
            v-if="row.found"
            :id="`${idPrefix}-${index}`"
            :found="row.found"
            :mark="row.mark"
            :is-active="`${idPrefix}-${index}` === activeId"
            @choose="row.choose()"
            @hover="emit('hover', `${idPrefix}-${index}`)"
        />
        <SpotlightItem
            v-else
            :id="`${idPrefix}-${index}`"
            :name="row.name"
            :is-naming="row.isNaming"
            :typed="typed"
            :place="row.place"
            :icon="row.icon"
            :mark="row.mark"
            :is-active="`${idPrefix}-${index}` === activeId"
            :is-dangerous="row.isDangerous"
            @choose="row.choose()"
            @hover="emit('hover', `${idPrefix}-${index}`)"
        />
    </template>
</template>
