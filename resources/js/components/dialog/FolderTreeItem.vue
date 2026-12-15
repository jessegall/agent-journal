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
    loadingText: string;
    emptyText: string;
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
                class="flex w-full items-center gap-1.5 py-1.5 pr-3 text-left text-field text-text"
                :class="isPicked ? 'bg-sel font-medium' : 'hover:bg-hover'"
                :style="{ paddingLeft: `${12 + entry.depth * 16}px` }"
                :title="entry.path"
                data-path-picker-folder
                @click="emit('choose')"
            >
                <span class="text-text-3 transition-transform" :class="{ 'rotate-90': entry.isOpen }">
                    <Icon name="chevron" :size="12" />
                </span>
                <span class="text-text-2"><Icon name="folder" :size="14" /></span>
                <span class="min-w-0 truncate">{{ folderNameOf(entry.path) }}</span>
            </BaseButton>
        </template>
        <template #loading>
            <LoadingText class="py-1.5" :style="{ paddingLeft: `${28 + entry.depth * 16}px` }" :text="loadingText" />
        </template>
        <template #empty>
            <p class="py-1.5 text-small text-text-3" :style="{ paddingLeft: `${28 + entry.depth * 16}px` }">
                {{ emptyText }}
            </p>
        </template>
    </SwitchCase>
</template>
