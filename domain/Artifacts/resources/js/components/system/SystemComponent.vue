<script setup lang="ts">
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import FoldedSection from "@components/display/FoldedSection.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";
import type { SystemComponentData } from "@generated/types/artifacts";
import SystemFrame from "./SystemFrame.vue";
import { inTheme } from "./drawingAddress";

/**
 * One component of a design system: the others of its group, its drawing light and dark, and what its README says.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    detail: SystemComponentData;
}>();

/** A table with more rows than this stays folded until it is opened. */
const FOLDED_ROWS = 5;

// ----------[ State ]----------

const shownTheme = ref(props.detail.frames[0]?.id ?? "");
</script>

<template>
    <div class="grid min-h-0 flex-1 grid-cols-1 @min-[720px]:grid-cols-[208px_minmax(0,1fr)]" data-system-component>
        <nav class="hidden min-h-0 flex-col gap-px overflow-auto border-r border-line px-2 py-3.5 @min-[720px]:flex">
            <Link :href="detail.allHref" class="mb-2 rounded-control px-2 py-1 text-text-3 hover:bg-hover">
                {{ translate("artifacts.frontend.system.all_count", { count: detail.total }) }}
            </Link>
            <p class="m-0 px-2 py-1 font-semibold">
                {{ detail.group }}
                <span class="pl-1 font-normal text-text-3">{{ detail.siblings.length }}</span>
            </p>
            <template v-for="sibling in detail.siblings" :key="sibling.name">
                <Link
                    :href="sibling.href"
                    class="min-h-7 truncate rounded-control px-2 py-1 text-text-2 hover:bg-hover"
                    :class="{ 'bg-sel font-medium text-text': sibling.isOpen }"
                    data-system-sibling
                >
                    {{ sibling.name }}
                </Link>
            </template>
        </nav>
        <div class="min-h-0 min-w-0 overflow-auto" scroll-region>
            <div class="px-5 py-5 @min-[720px]:px-7 @min-[720px]:py-6">
                <Link :href="detail.allHref" class="text-small text-text-3 @min-[720px]:hidden">
                    {{ translate("artifacts.frontend.system.all_count", { count: detail.total }) }}
                </Link>
                <h1 class="m-0 text-stat font-semibold">{{ detail.name }}</h1>
                <template v-if="detail.summary">
                    <p class="mt-1.5 max-w-160 text-empty text-text-2">{{ detail.summary }}</p>
                </template>
            </div>
            <template v-if="detail.frames.length > 1">
                <div class="px-5 pb-3 @min-[720px]:hidden">
                    <SegmentedControl
                        v-model="shownTheme"
                        :label="translate('artifacts.frontend.system.theme')"
                        :items="detail.frames.map((frame) => ({ value: frame.id, label: frame.label }))"
                        fills
                    />
                </div>
            </template>
            <div class="grid border-t border-line" :class="{ '@min-[900px]:grid-cols-2': detail.frames.length > 1 }">
                <template v-for="frame in detail.frames" :key="frame.id">
                    <div
                        class="flex min-h-48 min-w-0 items-center justify-center border-b border-line p-3 @min-[900px]:not-first:border-l"
                        :class="{ 'hidden @min-[720px]:flex': detail.frames.length > 1 && frame.id !== shownTheme }"
                        :data-system-pane="frame.id"
                    >
                        <template v-if="frame.frame"><SystemFrame :frame="frame.frame" /></template>
                        <template v-else>
                            <span class="text-small text-text-3">{{ frame.line }}</span>
                        </template>
                    </div>
                </template>
            </div>
            <div class="grid gap-x-14 gap-y-6 px-5 py-6 @min-[900px]:grid-cols-2 @min-[900px]:px-7">
                <template v-for="section in detail.sections" :key="section.title">
                    <template v-if="section.rows > FOLDED_ROWS">
                        <FoldedSection :title="`${section.title} ${section.rows}`">
                            <RichText :html="section.html" />
                        </FoldedSection>
                    </template>
                    <template v-else>
                        <section class="min-w-0" data-system-facts>
                            <h2 class="m-0 mb-2 text-body font-semibold">{{ section.title }}</h2>
                            <RichText :html="section.html" />
                        </section>
                    </template>
                </template>
            </div>
        </div>
    </div>
</template>
