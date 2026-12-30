<script setup lang="ts">
import { computed } from "vue";
import DisclosureItem from "@components/list/DisclosureItem.vue";
import { translate } from "@shared/translate";
import type { ChatGitMoveData } from "@generated/types/chat";

/**
 * The files one Git command brought in, as one row that opens to them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    move: ChatGitMoveData;
    count: number;
}>();

const open = defineModel<boolean>("open", { required: true });

// ----------[ Computed ]----------

const label = computed(() => translate(`chat.frontend.list.git_move.${props.move.type}`, { count: props.count }));
</script>

<template>
    <DisclosureItem v-model:open="open" variant="custom" class="min-w-0 bg-bg" data-chat-git-move row="beside">
        <template #row>
            <span class="min-w-0 flex-1 truncate" data-chat-git-move-label>{{ label }}</span>
        </template>
        <template #detail>
            <ol class="border-t border-line pl-4">
                <slot />
            </ol>
        </template>
    </DisclosureItem>
</template>
