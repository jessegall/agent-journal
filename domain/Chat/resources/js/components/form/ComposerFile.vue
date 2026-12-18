<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * One file a message takes along, an image as its picture and any other by its name, with a button that leaves it out.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    preview: string | null;
}>();

const emit = defineEmits<{
    remove: [];
}>();

const REMOVE_FILE_LABEL = translate("chat.frontend.form.composer_files.remove_the_file");
</script>

<template>
    <template v-if="preview">
        <div class="relative" data-chat-file-image>
            <img
                :src="preview"
                :alt="name"
                class="block max-h-40 max-w-60 rounded-field border border-line object-contain"
            />
            <span class="absolute top-1 right-1 flex rounded-field bg-raised">
                <IconButton icon="close" size="xs" :label="REMOVE_FILE_LABEL" @click.stop="emit('remove')" />
            </span>
        </div>
    </template>
    <template v-else>
        <Chip class="flex items-center gap-1">
            <Icon name="attach" :size="12" />
            <span class="max-w-[24ch] truncate">{{ name }}</span>
            <IconButton icon="close" size="xs" :label="REMOVE_FILE_LABEL" @click.stop="emit('remove')" />
        </Chip>
    </template>
</template>
