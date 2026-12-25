<script setup lang="ts">
import LandingLines from "@components/list/LandingLines.vue";
import WholeListLink from "@components/list/WholeListLink.vue";
import type { TagGroupData } from "@generated/types/tags";

/**
 * The newest records of one sort with a tag, and the way to all of them when there are more.
 */

// ----------[ Setup ]----------

defineProps<{
    group: TagGroupData;
}>();
</script>

<template>
    <div>
        <LandingLines :section="group.section" />
        <template v-if="group.all">
            <WholeListLink :href="group.all.href" class="mt-2" data-all-of-sort>{{ group.all.label }}</WholeListLink>
        </template>
    </div>
</template>
