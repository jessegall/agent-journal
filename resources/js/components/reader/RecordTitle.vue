<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { dateTime } from "@shared/format";
import type { RecordReaderData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A record's whole title at the start of its content, with its state as a badge and its facts under it, and in a narrow
 * reader its times too, then its subtitle. It tells whether the title is in sight, so the bar above names the record
 * once it is not.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

const emit = defineEmits<{
    seen: [isSeen: boolean];
}>();

// ----------[ State ]----------

const heading = useTemplateRef<HTMLElement>("heading");
let observer: IntersectionObserver | undefined;

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const factLine = computed(() => props.reader.facts.join(" · "));

const timeLine = computed(() =>
    props.reader.fields
        .filter((field) => field.isTime)
        .map((field) => `${field.label} ${dateTime(field.value)}`)
        .join(" · "),
);

const hasLine = computed(() => Boolean(props.reader.state) || factLine.value !== "" || timeLine.value !== "");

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
            <p class="mt-1 flex flex-wrap items-center gap-x-2 text-small text-text-3" data-reader-meta>
                <template v-if="reader.state">
                    <StateBadge :label="reader.state.label" :tone="reader.state.tone" />
                </template>
                <template v-if="factLine">
                    <span>{{ factLine }}</span>
                </template>
                <template v-if="timeLine">
                    <span class="@3xl:hidden" data-reader-times>{{ timeLine }}</span>
                </template>
            </p>
        </template>
        <template v-if="reader.subtitle">
            <p class="mt-3 text-body text-pretty text-text-2" data-reader-abstract>{{ reader.subtitle }}</p>
        </template>
    </div>
</template>
