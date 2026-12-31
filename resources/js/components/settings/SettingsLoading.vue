<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * The place of a part of a settings page that is on its way: as many empty items as it is given, each as high as a real
 * one, so nothing below them moves once it is there.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 3,
    },
);

const WIDTHS = ["w-32", "w-44", "w-28", "w-36"];
</script>

<template>
    <div class="shown-late" aria-busy="true" data-settings-loading>
        <template v-for="item in count" :key="item">
            <SettingsBand class="flex min-h-15 items-center">
                <SkeletonBar :class="WIDTHS[(item - 1) % WIDTHS.length]" />
            </SettingsBand>
        </template>
    </div>
</template>
