<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { computed, onBeforeUnmount, watch } from "vue";

/**
 * The files a message takes along, each with a button that leaves it out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: File[];
}>();

const emit = defineEmits<{
    removeFile: [index: number];
}>();

const REMOVE_FILE_LABEL = translate("chat.frontend.form.composer_files.remove_the_file");

// ----------[ Computed ]----------

const previews = computed(() => props.files.map(previewOf));

// ----------[ Watchers ]----------

watch(previews, releaseReplaced);

// ----------[ Lifecycle ]----------

onBeforeUnmount(releasePreviews);

// ----------[ Methods ]----------

function previewOf(file: File): string | null {
    return file.type.startsWith("image/") ? URL.createObjectURL(file) : null;
}

function releasePreviews(): void {
    previews.value.forEach(releasePreview);
}

function releaseReplaced(_shown: (string | null)[], replaced: (string | null)[]): void {
    replaced.forEach(releasePreview);
}

function releasePreview(preview: string | null): void {
    if (preview) URL.revokeObjectURL(preview);
}
</script>

<template>
    <ul class="mb-2 flex flex-wrap gap-1.5" data-chat-files>
        <template v-for="(file, index) in files" :key="`${file.name}-${index}`">
            <li>
                <template v-if="previews[index]">
                    <div class="relative" data-chat-file-image>
                        <img
                            :src="previews[index]!"
                            :alt="file.name"
                            class="block max-h-40 max-w-60 rounded-field border border-line object-contain"
                        />
                        <span class="absolute top-1 right-1 flex rounded-field bg-raised">
                            <IconButton
                                icon="close"
                                size="xs"
                                :label="REMOVE_FILE_LABEL"
                                @click.stop="emit('removeFile', index)"
                            />
                        </span>
                    </div>
                </template>
                <template v-else>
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
                </template>
            </li>
        </template>
    </ul>
</template>
