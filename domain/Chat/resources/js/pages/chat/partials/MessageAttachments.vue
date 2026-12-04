<script setup lang="ts">
import type { UploadResource } from "@shared/CoreTypes";
import Icon from "@components/icon/Icon.vue";

/**
 * The files a message carries, each by its name and size.
 */
defineProps<{ attachments: UploadResource[] }>();

const KILOBYTE = 1024;

function sizeOf(bytes: number): string {
    if (bytes < KILOBYTE) {
        return `${bytes} B`;
    }

    if (bytes < KILOBYTE * KILOBYTE) {
        return `${Math.round(bytes / KILOBYTE)} KB`;
    }

    return `${(bytes / (KILOBYTE * KILOBYTE)).toFixed(1)} MB`;
}
</script>

<template>
    <ul aria-label="Attached files" class="mt-1 flex flex-wrap gap-1.5" data-message-attachments>
        <template v-for="attachment in attachments" :key="attachment.id">
            <li class="flex items-center gap-1 rounded-md border border-border-3 px-2 py-0.5 text-small text-text-3">
                <Icon name="attach" :size="12" />
                <span class="max-w-60 truncate">{{ attachment.name }}</span>
                <span class="text-text-4">{{ sizeOf(attachment.size) }}</span>
            </li>
        </template>
    </ul>
</template>
