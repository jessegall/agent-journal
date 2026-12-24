<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { FindingLocationData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";

/**
 * Findings one by one, each with its file and line above its rule, or beside it where there is room, which open in the
 * code; with a way to all of them where these are only the first.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title: string;
        count: number;
        locations: readonly FindingLocationData[];
        hrefOf: (id: string) => string;
        allHref?: string;
        wide?: boolean;
    }>(),
    {
        allHref: undefined,
        wide: false,
    },
);
</script>

<template>
    <section :aria-label="title" :data-finding-locations="title">
        <header class="flex h-7 items-center gap-2 px-4 text-small text-text-3 sm:px-6">
            <h2 class="text-[13.5px] font-semibold text-text">{{ title }}</h2>
            <span class="tabular-nums">{{ numberText(count) }}</span>
            <span class="flex-1" />
            <template v-if="allHref">
                <Link :href="allHref" class="hover:text-text" data-finding-all>
                    {{ translate("plugins.frontend.findings.all") }}
                </Link>
            </template>
        </header>
        <ul class="m-0 list-none p-0">
            <template v-for="location in locations" :key="location.id">
                <li>
                    <Link
                        :href="hrefOf(location.id)"
                        :class="{ 'sm:flex sm:h-8.5 sm:items-center sm:gap-3 sm:py-0': wide }"
                        class="mx-1.5 block rounded-button px-2.5 py-1 outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:mx-3 sm:px-3"
                        data-finding-location
                    >
                        <span
                            class="block truncate font-mono text-small text-text"
                            :class="{ 'sm:min-w-0 sm:flex-1': wide }"
                            :title="`${location.path}:${location.line}`"
                        >
                            {{ location.path }}:{{ location.line }}
                        </span>
                        <span class="block truncate text-small text-text-3" :class="{ 'sm:w-30 sm:flex-none': wide }">
                            {{ location.rule }}
                        </span>
                    </Link>
                </li>
            </template>
        </ul>
    </section>
</template>
