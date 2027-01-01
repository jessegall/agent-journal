<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import PathText from "@components/text/PathText.vue";
import type { ChatFolderData } from "@generated/types/chat";

/**
 * The folders of one of your machines, each with its project's name and where it is.
 */

// ----------[ Setup ]----------

defineProps<{
    folders: ChatFolderData[];
}>();

const emit = defineEmits<{
    choose: [folder: ChatFolderData];
}>();
</script>

<template>
    <ul class="self-stretch overflow-hidden rounded-card border border-border" data-folder-list>
        <li v-for="folder in folders" :key="folder.id" class="border-border not-first:border-t">
            <BaseButton
                class="flex w-full cursor-pointer items-center gap-3 px-3 py-2.5 text-left hover:bg-hover"
                :data-folder="folder.project"
                @click="emit('choose', folder)"
            >
                <IconTile icon="folder" />
                <span class="grid min-w-0 flex-1">
                    <span class="truncate text-field text-text">{{ folder.name }}</span>
                    <PathText v-if="folder.path" :path="folder.path" class="text-small text-text-3" />
                </span>
                <Icon name="chevron" :size="14" class="text-text-4" />
            </BaseButton>
        </li>
    </ul>
</template>
