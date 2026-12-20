<script setup lang="ts">
import { computed } from "vue";
import type { RecordReaderData } from "@/generated/types/core";

/**
 * A record's whole title at the start of its content, with its kind, number and facts under it, then its subtitle.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

// ----------[ Computed ]----------

const metaLine = computed(() => [props.reader.meta, ...props.reader.facts].filter(Boolean).join(" · "));
</script>

<template>
    <div class="px-6 pt-5" data-record-title>
        <h3 class="text-reader font-semibold text-pretty text-text">{{ reader.title }}</h3>
        <p class="mt-1 text-small text-text-3" data-reader-meta>{{ metaLine }}</p>
        <template v-if="reader.subtitle">
            <p class="mt-3 text-body text-pretty text-text-2" data-reader-abstract>{{ reader.subtitle }}</p>
        </template>
    </div>
</template>
