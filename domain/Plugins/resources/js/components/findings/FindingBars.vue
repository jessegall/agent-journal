<script setup lang="ts">
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import type { FindingGroupData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { barWidth } from "../../composables/findingNumbers";
import FindingBarCounts from "./FindingBarCounts.vue";

/**
 * The findings by rule or by folder, each a bar as long as its part of them that opens it; behind it how many there are,
 * and what is new and gone. The first ones show, and the others once they are asked for.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        title: string;
        groups: readonly FindingGroupData[];
        total?: number;
        limit: number;
        hrefOf: (value: string) => string;
        hasChanges?: boolean;
        isCode?: boolean;
        dense?: boolean;
        unchecked?: readonly string[];
    }>(),
    {
        total: undefined,
        hasChanges: false,
        isCode: false,
        dense: false,
        unchecked: () => [],
    },
);

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const longest = computed(() => Math.max(0, ...props.groups.map((group) => group.count)));
const hasMore = computed(() => !isWhole.value && props.groups.length > props.limit + 1);
const shown = computed(() => (hasMore.value ? props.groups.slice(0, props.limit) : props.groups));
const more = computed(() => props.groups.slice(shown.value.length));
const moreCount = computed(() => more.value.reduce((sum, group) => sum + group.count, 0));
const hasGone = computed(() => props.hasChanges && props.groups.some((group) => group.gone !== null));
const nameClass = computed(() => (props.isCode ? "font-mono text-small sm:w-46.5" : "text-body sm:w-42"));

const lineClass = computed(() => [
    "mx-1.5 flex items-center gap-x-3 rounded-button px-2.5 text-text outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:px-3",
    props.dense
        ? "min-h-8 sm:-mx-3"
        : "min-h-13 flex-wrap content-center gap-y-0 sm:mx-3 sm:h-9 sm:min-h-0 sm:flex-nowrap",
]);
</script>

<template>
    <section :aria-label="title" :data-finding-bars="title">
        <header class="flex h-7 items-center gap-3 px-4 text-small text-text-3" :class="dense ? 'sm:px-0' : 'sm:px-6'">
            <h2 class="text-[13.5px] font-semibold text-text">{{ title }}</h2>
            <template v-if="hasChanges">
                <span class="flex-1" />
                <span class="w-11 text-right max-sm:hidden">{{ translate("plugins.frontend.findings.new") }}</span>
                <template v-if="hasGone">
                    <span class="w-11 text-right max-sm:hidden">{{ translate("plugins.frontend.findings.gone") }}</span>
                </template>
            </template>
        </header>
        <ul class="m-0 list-none p-0">
            <template v-for="group in shown" :key="group.value">
                <li>
                    <Link :href="hrefOf(group.value)" :class="lineClass" data-finding-bar>
                        <span
                            class="min-w-0 truncate max-sm:flex-1 sm:flex-none"
                            :class="nameClass"
                            :title="group.label"
                        >
                            {{ group.label }}
                        </span>
                        <span
                            class="min-w-0 max-sm:order-last max-sm:mt-1 max-sm:basis-full sm:flex-1"
                            aria-hidden="true"
                        >
                            <span
                                class="block h-1.25 min-w-0.75 rounded-[2px] bg-tone-work sm:h-2"
                                :style="{ width: barWidth(group.count, longest) }"
                            />
                        </span>
                        <FindingBarCounts
                            :count="group.count"
                            :total="total"
                            :has-new="hasChanges"
                            :has-gone="hasGone"
                            :added="group.new"
                            :gone="group.gone"
                        />
                    </Link>
                </li>
            </template>
            <template v-if="hasMore">
                <li>
                    <BaseButton
                        class="w-[calc(100%-0.75rem)] text-left sm:w-[calc(100%-1.5rem)]"
                        :class="[lineClass, { 'sm:w-[calc(100%+1.5rem)]!': dense }]"
                        data-finding-bars-more
                        @click="isWhole = true"
                    >
                        <span class="text-body text-text-2">
                            {{ translate("plugins.frontend.findings.more", { count: more.length }) }}
                        </span>
                        <span class="flex-1" />
                        <FindingBarCounts :count="moreCount" :total="total" :has-new="hasChanges" :has-gone="hasGone" />
                    </BaseButton>
                </li>
            </template>
            <template v-for="folder in unchecked" :key="folder">
                <li class="pointer-events-none" :class="lineClass">
                    <span class="min-w-0 flex-1 truncate" :class="nameClass" :title="folder">{{ folder }}</span>
                    <span class="flex-none text-small text-tone-warn">
                        {{ translate("plugins.frontend.findings.not_checked") }}
                    </span>
                </li>
            </template>
        </ul>
    </section>
</template>
