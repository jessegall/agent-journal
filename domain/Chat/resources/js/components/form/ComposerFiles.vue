<script setup lang="ts">
import ComposerFile from "./ComposerFile.vue";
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
                <ComposerFile
                    :name="file.name"
                    :preview="previews[index] ?? null"
                    @remove="emit('removeFile', index)"
                />
            </li>
        </template>
    </ul>
</template>
