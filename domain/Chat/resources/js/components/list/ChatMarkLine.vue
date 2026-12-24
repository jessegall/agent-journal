<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import QuietLine from "@components/list/QuietLine.vue";
import type { ChatMarkEntryData } from "@generated/types/chat";
import { useShownPaths } from "@shared/shownPath";
import SearchMarkLine from "./SearchMarkLine.vue";

/**
 * A mark in the chat as the design draws it: one quiet line of an icon and what the agent is doing or did, which
 * opens the mark's dialog when clicked, and whose menu copies its text.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: ChatMarkEntryData;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <template v-if="mark.search">
        <SearchMarkLine :search="mark.search" :author="mark.author.name" @open="emit('open')" />
    </template>
    <template v-else>
        <span class="group/mark relative flex items-center gap-1 self-start">
            <QuietLine
                :icon="mark.icon"
                :text="mark.text"
                :data-context-menu="mark.contextMenu?.mark"
                data-chat-mark
                @click="emit('open')"
            >
                <template v-if="mark.details.length > 0">
                    <span
                        class="max-w-72 min-w-0 self-center truncate text-[10px] leading-4 text-text-4 opacity-80"
                        data-chat-mark-detail
                    >
                        {{ shown(mark.details[0].value) }}
                    </span>
                </template>
            </QuietLine>
            <template v-if="mark.contextMenu">
                <span
                    class="absolute top-1/2 left-full hidden -translate-y-1/2 group-focus-within/mark:inline-flex group-hover/mark:inline-flex pointer-coarse:inline-flex"
                >
                    <ItemMenuButton :mark="mark.contextMenu.mark" :subject="mark.text" />
                </span>
            </template>
        </span>
    </template>
</template>
