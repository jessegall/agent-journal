<script setup lang="ts">
import { onMounted, shallowRef, useTemplateRef } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";
import ChatFileEdit from "./ChatFileEdit.vue";
import type { ChatFileEditData } from "@generated/types/chat";

/**
 * The files a chat's agent changed, newest last, each a card or flush against the next. The pane they scroll in follows the
 * newest, unless the reader scrolled up.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        edits: ChatFileEditData[];
        isFlush?: boolean;
        showsEveryLine?: boolean;
    }>(),
    {
        isFlush: false,
        showsEveryLine: false,
    },
);

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const pane = shallowRef<HTMLElement | null>(null);

// ----------[ Composables ]----------

useFollowBottom(pane, () => props.edits.at(-1)?.key);

// ----------[ Lifecycle ]----------

onMounted(() => (pane.value = list.value?.closest<HTMLElement>("[scroll-region]") ?? null));
</script>

<template>
    <ol ref="list" class="flex flex-col" :class="isFlush ? '' : 'gap-3 p-3'" data-chat-file-edits>
        <template v-for="edit in edits" :key="edit.key">
            <ChatFileEdit :edit="edit" :is-flush="isFlush" :shows-every-line="showsEveryLine" />
        </template>
    </ol>
</template>
