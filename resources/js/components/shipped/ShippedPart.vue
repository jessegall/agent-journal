<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import ShippedSide from "@components/shipped/ShippedSide.vue";
import type { ShippedPartData, ShippedStateData } from "@/generated/types/core";

/**
 * One changed part of a shipped record beside its original; one a new version leaves alone says it stays the user's.
 */

// ----------[ Setup ]----------

defineProps<{
    part: ShippedPartData;
    state: ShippedStateData;
}>();
</script>

<template>
    <section class="border-b border-line" data-shipped-part>
        <template v-if="state.isNewVersion && !part.hasNewVersion">
            <div class="flex items-center gap-3 px-6 py-3">
                <h3 class="flex-none text-body font-semibold text-text">{{ part.label }}</h3>
                <span class="min-w-0 truncate text-small text-text-3">{{ part.summary }}</span>
                <span class="ml-auto flex-none text-small text-text-3">{{ state.staysLabel }}</span>
            </div>
        </template>
        <template v-else>
            <div class="flex items-center gap-2 px-6 pt-3">
                <h3 class="mr-auto text-body font-semibold text-text">{{ part.label }}</h3>
                <template v-if="part.keep">
                    <PageActionButton :action="part.keep" is-quiet />
                </template>
                <template v-if="part.take">
                    <PageActionButton :action="part.take" />
                </template>
            </div>
            <div class="grid grid-cols-1 divide-line @max-2xl:divide-y @2xl:grid-cols-2 @2xl:divide-x">
                <ShippedSide :label="state.mineLabel" :runs="part.mine" is-marked />
                <ShippedSide :label="state.originalLabel" :runs="part.original" :is-marked="state.isNewVersion" />
            </div>
        </template>
    </section>
</template>
