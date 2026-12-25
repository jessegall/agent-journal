<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * The pages that belong to the one that is read, each with where it stands.
 */

// ----------[ Setup ]----------

defineProps<{
    links: ReadingLinkData[];
}>();
</script>

<template>
    <section class="flex flex-col" data-related-links>
        <h2 class="m-0 mb-2 text-body font-normal text-text-3">{{ translate("core.frontend.reading.related") }}</h2>
        <template v-for="link in links" :key="link.href">
            <Link
                :href="link.href"
                class="group flex min-h-10 items-center gap-3 rounded-control text-body text-text hover:text-text-2 focus-visible:outline-2 focus-visible:outline-focus max-[760px]:min-h-11 max-[760px]:text-[15px]"
            >
                <template v-if="link.icon">
                    <Icon :name="link.icon" :size="15" class="flex-none text-text-2" />
                </template>
                <span class="min-w-0 flex-1">{{ link.label }}</span>
                <template v-if="link.note">
                    <span class="flex-none text-small text-text-3">{{ link.note }}</span>
                </template>
            </Link>
        </template>
    </section>
</template>
