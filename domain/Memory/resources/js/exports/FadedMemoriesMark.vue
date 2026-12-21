<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import ListGroup from "@components/list/ListGroup.vue";
import ListItem from "@components/list/ListItem.vue";
import { translate } from "@shared/translate";
import type { FadedMemoriesMarkData } from "@generated/types/memory";

/**
 * The memories a compaction removed or made fade, in the dialog of its chat mark: each with its number, the start of its
 * text and its weight, and opened with a click.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: FadedMemoriesMarkData;
}>();

// ----------[ Computed ]----------

const groups = computed(() =>
    [
        { label: translate("memory.frontend.faded_memories_mark.removed"), memories: props.content.removed },
        { label: translate("memory.frontend.faded_memories_mark.faded"), memories: props.content.faded },
    ].filter((group) => group.memories.length > 0),
);
</script>

<template>
    <div data-faded-memories>
        <template v-for="group in groups" :key="group.label">
            <ListGroup :label="group.label" :count="group.memories.length" />
            <Link
                v-for="memory in group.memories"
                :key="memory.number"
                :href="memory.href"
                class="group/link block outline-none"
                data-faded-memory
            >
                <ListItem variant="panel" opens static>
                    <template #title>
                        <span class="mr-1.5 text-text-4 tabular-nums">#{{ memory.number }}</span>
                        <span>{{ memory.text }}</span>
                    </template>
                    <template #subline>{{ memory.line }}</template>
                </ListItem>
            </Link>
        </template>
    </div>
</template>
