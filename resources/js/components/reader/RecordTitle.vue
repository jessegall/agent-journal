<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { useAskForPart } from "@components/reader/readerPart";
import Chip from "@components/display/Chip.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import ReaderGlance from "@components/reader/ReaderGlance.vue";
import { SHOWN_ON_TOP, useDetailsPlace } from "@components/reader/detailsPlace";
import { hasGlanceIn, titleLineOf } from "@components/reader/readerFacts";
import type { ShownRecord } from "@components/reader/shownRecord";
import { useShownPaths } from "@shared/shownPath";

/**
 * A record's whole title at the start of its content, over its state, its facts and what the domains add, and without a
 * column of details its times or the fields it chose too, or what counts of the hidden ones, then its subtitle. The seen
 * event says whether the title is in sight, so the bar above names the record once it is not.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: ShownRecord;
}>();

const emit = defineEmits<{
    seen: [isSeen: boolean];
}>();

// ----------[ State ]----------

const heading = useTemplateRef<HTMLElement>("heading");
let observer: IntersectionObserver | undefined;

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const askForPart = useAskForPart();
const place = useDetailsPlace();

// ----------[ Computed ]----------

const factLine = computed(() => props.reader.facts.join(" · "));
const titleLine = computed(() => titleLineOf(props.reader));
const partLink = computed(() => props.reader.sectionPart?.link);
const hasGlance = computed(() => place.value === "hidden" && hasGlanceIn(props.reader));

const hasLine = computed(
    () =>
        hasGlance.value ||
        Boolean(props.reader.state ?? partLink.value) ||
        factLine.value !== "" ||
        titleLine.value !== "" ||
        props.reader.titleExtensions.length > 0,
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (heading.value === null) return;

    observer = new IntersectionObserver(([entry]) => emit("seen", entry?.isIntersecting ?? true));
    observer.observe(heading.value);
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div class="px-6 pt-5" data-record-title>
        <h2 ref="heading" class="text-reader font-semibold text-pretty text-text">{{ shown(reader.title) }}</h2>
        <template v-if="hasLine">
            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-small text-text-3" data-reader-meta>
                <template v-if="reader.badge">
                    <Chip variant="inverse" :title="reader.badge.hint" data-item-badge>{{ reader.badge.label }}</Chip>
                </template>
                <template v-if="reader.state">
                    <StateBadge :label="reader.state.label" :tone="reader.state.tone" />
                </template>
                <template v-if="factLine">
                    <span>{{ factLine }}</span>
                </template>
                <template v-if="titleLine">
                    <span :class="SHOWN_ON_TOP[place]" data-reader-times>{{ titleLine }}</span>
                </template>
                <template v-if="hasGlance"><ReaderGlance :reader="reader" /></template>
                <template v-if="partLink">
                    <BaseButton
                        class="rounded-control text-text-2 hover:text-text hover:underline focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:py-3"
                        data-reader-part-link
                        @click="askForPart({ isWriting: false })"
                    >
                        {{ partLink }}
                    </BaseButton>
                </template>
                <template v-for="part in reader.titleExtensions" :key="part.component.path">
                    <PageComponent :named="part.component" :part="part" />
                </template>
            </div>
        </template>
        <template v-if="reader.subtitle">
            <p class="mt-3 text-body text-pretty text-text-2" data-reader-abstract>{{ reader.subtitle }}</p>
        </template>
    </div>
</template>
