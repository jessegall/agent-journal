<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { SetupsData, VersionData } from "@/generated/types/core";
import VersionSummary from "./VersionSummary.vue";

/**
 * The System section above its settings: the journal's version with Update now, then every setup with how far the
 * viewer came and the way to start, continue or restart it.
 */

// ----------[ Setup ]----------

defineProps<{
    version: VersionData;
    setups: SetupsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex max-w-190 flex-col gap-6 px-8 pt-6" data-system-summary>
        <VersionSummary :version="version" />
        <section class="flex flex-col gap-2" data-setups>
            <h3 class="px-0.5 text-small font-semibold text-text-2">{{ setups.title }}</h3>
            <div class="overflow-hidden rounded-card border border-line">
                <template v-for="item in setups.items" :key="item.key">
                    <ListPageItem :item="item" />
                </template>
            </div>
            <p class="px-0.5 text-small text-text-3">{{ setups.note }}</p>
        </section>
    </div>
</template>
