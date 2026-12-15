<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import WayCards from "@components/list/WayCards.vue";
import type { ListLandingData } from "@/generated/types/core";

/**
 * What a list with no records shows over the whole width in place of the list: its mark, a title, a line on what the
 * list is for and a card for every way to add.
 */

// ----------[ Setup ]----------

defineProps<{
    landing: ListLandingData;
}>();
</script>

<template>
    <section class="flex w-full max-w-270 flex-1 flex-col justify-center gap-6 px-16 pt-12 pb-18" data-list-start>
        <div class="flex flex-col gap-2">
            <span class="text-text-2"><Icon :name="landing.icon" :size="22" /></span>
            <h2 class="text-reader font-semibold text-text">{{ landing.startTitle }}</h2>
            <p class="max-w-[62ch] text-body text-text-2">{{ landing.startLine }}</p>
        </div>
        <template v-if="landing.ways.length > 0">
            <WayCards :ways="landing.ways" stacked />
        </template>
    </section>
</template>
