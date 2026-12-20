<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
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

const written = computed(() => `${props.entry.writer} · ${clockTime(props.entry.writtenAt)}`);
</script>

<template>
    <div class="px-6 py-2 text-body" data-timeline-entry>
        <p class="whitespace-pre-wrap text-text" v-text="entry.text" />
        <p class="flex items-center gap-1.5 text-small text-text-3">
            {{ written }}
            <template v-if="entry.isImportant">
                <span class="flex items-center gap-1 text-tone-warn">
                    <Icon name="flag" :size="12" />
                    {{ importantLabel }}
                </span>
            </template>
        </p>
    </div>
</template>
