<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * The files a message takes along, each with a button that leaves it out.
 */

// ----------[ Setup ]----------

defineProps<{
    files: File[];
}>();

const emit = defineEmits<{
    removeFile: [index: number];
}>();

const REMOVE_FILE_LABEL = translate("chat.frontend.form.composer_files.remove_the_file");
</script>

<template>
    <ul class="mb-2 flex flex-wrap gap-1.5" data-chat-files>
        <template v-for="(file, index) in files" :key="`${file.name}-${index}`">
            <li>
                <Chip class="flex items-center gap-1">
                    <Icon name="attach" :size="12" />
                    <span class="max-w-[24ch] truncate">{{ file.name }}</span>
                    <IconButton
                        icon="close"
                        size="xs"
                        :label="REMOVE_FILE_LABEL"
                        @click.stop="emit('removeFile', index)"
                    />
                </Chip>
            </li>
        </template>
    </ul>
</template>
