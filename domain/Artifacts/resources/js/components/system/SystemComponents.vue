<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Link, router } from "@inertiajs/vue3";
import SearchField from "@components/form/SearchField.vue";
import Select from "@components/form/Select.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { translate } from "@shared/translate";
import type { SystemListingData } from "@generated/types/artifacts";
import SystemDrawingCard from "./SystemDrawingCard.vue";

/**
 * The components of a design system: the groups at the left, a search, and the drawings. The group and the words stand
 * in the address.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    listing: SystemListingData;
}>();

// ----------[ State ]----------

const words = ref(props.listing.search ?? "");
const theme = ref(props.listing.themes[0]?.id ?? "");

// ----------[ Computed ]----------

const groupOptions = computed(() => props.listing.groups.map((group) => ({ value: group.href, label: group.name })));
const openHref = computed(() => props.listing.groups.find((group) => group.isOpen)?.href ?? "");

// ----------[ Watchers ]----------

watch(
    () => props.listing.search,
    (search) => (words.value = search ?? ""),
);

// ----------[ Methods ]----------

function search(typed: string): void {
    const address = new URL(props.listing.groups[0].href, window.location.origin);
    const words = typed.trim();
    const group = props.listing.group;
    const filters = {
        ...(group === null ? {} : { group }),
        ...(words === "" ? {} : { search: words }),
    };

    visit(address.pathname, filters);
}

function visit(href: string, data: Record<string, string> = {}): void {
    router.visit(href, { data, preserveState: true, preserveScroll: true, replace: true, only: ["listing"] });
}

function openGroup(href: string | null): void {
    if (href !== null) visit(href);
}
</script>

<template>
    <div class="grid min-h-0 flex-1 grid-cols-1 @min-[720px]:grid-cols-[208px_minmax(0,1fr)]" data-system-components>
        <nav class="hidden min-h-0 flex-col gap-px overflow-auto border-r border-line px-2 py-3.5 @min-[720px]:flex">
            <template v-for="group in listing.groups" :key="group.name">
                <Link
                    :href="group.href"
                    :only="['listing']"
                    preserve-state
                    class="flex min-h-7 items-center gap-2 rounded-control px-2 text-text-2 hover:bg-hover"
                    :class="{ 'bg-sel font-medium text-text': group.isOpen }"
                    data-system-group
                >
                    <span class="min-w-0 truncate">{{ group.name }}</span>
                    <i class="ml-auto text-text-3 not-italic tabular-nums">{{ group.count }}</i>
                </Link>
            </template>
        </nav>
        <div class="min-h-0 min-w-0 overflow-auto px-5 pt-3.5 pb-8 @min-[720px]:px-7 @min-[720px]:pt-5" scroll-region>
            <div class="flex items-center gap-2">
                <SearchField
                    v-model="words"
                    class="min-w-0 flex-1 @min-[720px]:max-w-80"
                    inset
                    :label="translate('artifacts.frontend.system.search', { count: listing.total })"
                    :search-delay="250"
                    @search="search"
                />
                <div class="w-34 @min-[720px]:hidden">
                    <Select
                        :model-value="openHref"
                        :options="groupOptions"
                        :aria-label="translate('artifacts.frontend.system.groups')"
                        @update:model-value="openGroup"
                    />
                </div>
                <span class="flex-1" />
                <template v-if="listing.themes.length > 1">
                    <div class="hidden @min-[720px]:block">
                        <SegmentedControl
                            v-model="theme"
                            :label="translate('artifacts.frontend.system.theme')"
                            :items="listing.themes.map((item) => ({ value: item.id, label: item.label }))"
                        />
                    </div>
                </template>
            </div>
            <template v-if="listing.sections.length === 0">
                <EmptyState :title="translate('artifacts.frontend.system.nothing')" />
            </template>
            <template v-for="section in listing.sections" :key="section.name">
                <section data-system-section>
                    <div class="mt-7 mb-2.5 flex items-baseline">
                        <h2 class="m-0 text-body font-semibold">
                            {{ section.name }}
                            <span class="pl-1 font-normal text-text-3">{{ section.count }}</span>
                        </h2>
                        <template v-if="section.moreHref">
                            <Link
                                :href="section.moreHref"
                                :only="['listing']"
                                preserve-state
                                class="ml-auto text-small text-text-3 hover:text-text"
                            >
                                {{ translate("artifacts.frontend.system.all_count", { count: section.count }) }}
                            </Link>
                        </template>
                    </div>
                    <div
                        class="grid grid-cols-1 gap-x-4 gap-y-4.5 @min-[900px]:grid-cols-3"
                        :class="{
                            '[&>*:nth-child(n+3)]:hidden @min-[900px]:[&>*:nth-child(n+3)]:flex': section.moreHref,
                        }"
                    >
                        <template v-for="card in section.cards" :key="card.name">
                            <SystemDrawingCard :card="card" :theme="theme" :search="listing.search ?? undefined" />
                        </template>
                    </div>
                </section>
            </template>
        </div>
    </div>
</template>
