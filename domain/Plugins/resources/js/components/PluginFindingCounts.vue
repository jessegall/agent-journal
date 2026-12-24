<script setup lang="ts">
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginFindingCountData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * How many findings each rule or folder has, the most first: a line narrows the findings to its own, and the chosen
 * one widens them again. Only the first few show until the others are asked for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    counts: readonly PluginFindingCountData[];
    only: string[];
}>();

const SHOWN_LIMIT = 6;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const shown = computed(() =>
    props.counts.filter((count, position) => isWhole.value || position < SHOWN_LIMIT || count.isChosen),
);

const foldLabel = computed(() =>
    isWhole.value
        ? translate("plugins.frontend.plugin_finding_counts.fewer")
        : translate("plugins.frontend.plugin_finding_counts.all", { count: props.counts.length }),
);
</script>

<template>
    <div class="min-w-0" :data-plugin-finding-counts="title">
        <h4 class="m-0 text-small font-medium text-text-3">{{ title }}</h4>
        <ul class="-mx-2 mt-0.5">
            <li v-for="count in shown" :key="count.label">
                <Link
                    :href="count.href"
                    :only="only"
                    preserve-state
                    preserve-scroll
                    replace
                    :aria-current="count.isChosen ? 'true' : undefined"
                    class="flex min-h-7.5 items-center gap-2 rounded-control px-2 text-small text-text-2 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                    :class="{ 'bg-sel text-text': count.isChosen }"
                    data-plugin-finding-count
                >
                    <span class="min-w-0 flex-1 truncate" :title="count.label">{{ count.label }}</span>
                    <template v-if="count.isChosen"><Icon name="close" :size="12" class="text-text-3" /></template>
                    <span class="text-text-3 tabular-nums">{{ count.count }}</span>
                </Link>
            </li>
        </ul>
        <template v-if="counts.length > SHOWN_LIMIT">
            <BaseButton
                class="mt-0.5 rounded-control text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                :aria-expanded="isWhole"
                @click="isWhole = !isWhole"
            >
                {{ foldLabel }}
            </BaseButton>
        </template>
    </div>
</template>
