<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { TimelineEntryData } from "@generated/types/tasks";

/**
 * One line of a log: when and by whom it was written, its text, and the Important mark when it is important.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: TimelineEntryData;
    importantLabel: string;
}>();

// ----------[ Computed ]----------

const written = computed(() => (props.entry.time ? `${props.entry.time} · ${props.entry.writer}` : props.entry.writer));
</script>

<template>
    <div class="flex items-start gap-3 border-t border-line px-6 py-2.5 text-body" data-timeline-entry>
        <span class="w-24 flex-none text-small text-text-3">{{ written }}</span>
        <div class="min-w-0 flex-1">
            <p class="whitespace-pre-wrap text-text" v-text="entry.text" />
            <template v-if="entry.isImportant">
                <p class="flex items-center gap-1.25 text-small text-tone-warn">
                    <Icon name="flag" :size="12" />
                    {{ importantLabel }}
                </p>
            </template>
        </div>
    </div>
</template>
