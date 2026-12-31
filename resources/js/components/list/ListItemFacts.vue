<script setup lang="ts">
import LevelMark from "@components/display/LevelMark.vue";
import Tooltip from "@components/display/Tooltip.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import ListFactsBadges from "@components/list/ListFactsBadges.vue";
import type { ListFactsData } from "@/generated/types/core";

/**
 * The second line of an item of a list, each fact in its own place so they stand under each other from row to row: room
 * for the priority's button, or the priority's mark where there is no button, the circle of who has it, the first badge with how many more, and a few words. The priority
 * is only read out here, as its button stands over the room for it.
 */

// ----------[ Setup ]----------

defineProps<{
    facts: ListFactsData;
    showsPriority: boolean;
    showsDetails: boolean;
    drawsPriority?: boolean;
}>();
</script>

<template>
    <span class="flex h-4.5 min-w-0 items-center gap-1.5" data-list-facts>
        <template v-if="showsPriority">
            <span class="size-4 flex-none">
                <template v-if="drawsPriority">
                    <LevelMark :mark="facts.priority.mark" :level="facts.priority.level" />
                </template>
                <span class="sr-only">{{ facts.priority.title }}: {{ facts.priority.label }}</span>
            </span>
        </template>
        <template v-if="showsDetails">
            <Tooltip :text="facts.assigneeLabel" side="right">
                <span class="flex" title="" data-list-facts-assignee>
                    <ActorAvatar :name="facts.assignee" class="ring-1 ring-border-2 ring-inset" />
                    <span class="sr-only">{{ facts.assigneeLabel }}</span>
                </span>
            </Tooltip>
            <template v-if="facts.badges.length > 0">
                <ListFactsBadges :badges="facts.badges" />
            </template>
            <template v-if="facts.words !== null">
                <span class="min-w-0 truncate">{{ facts.words }}</span>
            </template>
        </template>
    </span>
</template>
