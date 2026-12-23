<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { folderNameOf } from "@components/dialog/folderTree";
import type { FolderTreeEntry } from "@components/dialog/folderTree";

/**
 * One line of a tree of folders, further in the deeper it stands; the chosen folder stays marked until another is
 * chosen.
 */

// ----------[ Setup ]----------

defineProps<{
    entry: FolderTreeEntry;
    isPicked: boolean;
    note: string;
}>();

const emit = defineEmits<{
    choose: [];
}>();
</script>

<template>
    <SwitchCase :value="entry.kind">
        <template #folder>
            <BaseButton
                role="treeitem"
                :aria-expanded="entry.isOpen"
                :aria-selected="isPicked"
                class="flex min-h-8.5 w-full items-center gap-1.5 rounded-control pr-3 text-left text-card focus-visible:-outline-offset-2 max-[759px]:min-h-11"
                :class="isPicked ? 'bg-sel font-medium text-text' : 'text-text-2 hover:bg-hover'"
                :style="{ paddingLeft: `${12 + entry.depth * 16}px` }"
                :title="entry.path"
                data-path-picker-folder
                @click="emit('choose')"
            >
                <span class="text-text-3 transition-transform" :class="{ 'rotate-90': entry.isOpen }">
                    <Icon name="chevron" :size="12" />
                </span>
                <span class="text-text-3"><Icon name="folder" :size="14" /></span>
                <span class="min-w-0 truncate">{{ folderNameOf(entry.path) }}</span>
            </BaseButton>
        </template>
        <template #loading>
            <LoadingText class="py-1.5" :style="{ paddingLeft: `${28 + entry.depth * 16}px` }" :text="note" />
        </template>
        <template #empty>
            <p class="py-1.5 text-small text-text-3" :style="{ paddingLeft: `${28 + entry.depth * 16}px` }">
                {{ note }}
            </p>
        </template>
    </SwitchCase>
</template>
