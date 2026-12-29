<script setup lang="ts">
import TabCount from "@components/tabs/TabCount.vue";
import Icon from "@components/icon/Icon.vue";
import type { NavigationRowData } from "@/generated/types/all";

/**
 * What stands behind the name of a row of records: its mark, a green dot for what runs and a sign for what waits in a
 * queue, and its number. The collapsed sidebar shows only the mark, in the corner of the icon.
 */

// ----------[ Setup ]----------

defineProps<{
    row: NavigationRowData;
    isMini: boolean;
}>();
</script>

<template>
    <template v-if="row.mark !== null">
        <span class="inline-flex" :class="{ 'absolute top-1 right-1': isMini }" aria-hidden="true">
            <template v-if="row.mark === 'running'">
                <span class="size-1.5 rounded-full bg-tone-good" data-row-mark="running" />
            </template>
            <template v-else>
                <span class="text-text-4" data-row-mark="queued"><Icon name="clock" :size="12" /></span>
            </template>
        </span>
    </template>
    <template v-if="!isMini && row.count !== null">
        <TabCount :count="row.count" />
    </template>
    <template v-if="!isMini && row.hint !== null">
        <span class="sr-only">{{ row.hint }}</span>
    </template>
</template>
