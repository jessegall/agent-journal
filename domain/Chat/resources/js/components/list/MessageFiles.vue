<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { ChatMessageEntryData } from "@generated/types/chat";
import { pictureOf, sentPictureOf } from "../../sentImages";

/** The files of a sent or pending message. */

// ----------[ Setup ]----------

const props = defineProps<{
    attachments?: ChatMessageEntryData["attachments"];
    files?: File[];
}>();

// ----------[ Computed ]----------

const shownFiles = computed(() => {
    if (props.attachments) {
        return props.attachments.map((file) => ({
            key: file.id,
            name: file.name,
            picture: file.isImage ? (sentPictureOf(file.id) ?? file.href) : undefined,
            href: file.href,
            size: file.size,
            mark: file.contextMenu!.mark,
        }));
    }

    return (props.files ?? []).map((file, index) => ({
        key: index,
        name: file.name,
        picture: pictureOf(file),
        href: undefined,
        size: undefined,
        mark: undefined,
    }));
});
</script>

<template>
    <ul
        class="mb-1 flex flex-wrap gap-1.5"
        :data-chat-attachments="attachments ? '' : undefined"
        :data-chat-sent-files="files ? '' : undefined"
    >
        <template v-for="file in shownFiles" :key="file.key">
            <li class="inline-flex items-center" :class="{ 'gap-0.5': file.mark }">
                <template v-if="file.picture">
                    <component
                        :is="file.href ? 'a' : 'span'"
                        :href="file.href"
                        :target="file.href ? '_blank' : undefined"
                        class="block"
                        :data-chat-attachment-image="file.href ? '' : undefined"
                    >
                        <img
                            :src="file.picture"
                            :alt="file.name"
                            class="block max-h-60 max-w-full rounded-field border border-line object-contain"
                        />
                    </component>
                </template>
                <template v-else>
                    <component
                        :is="file.href ? 'a' : 'span'"
                        :href="file.href"
                        :download="file.href ? '' : undefined"
                        class="inline-flex items-center gap-1.5 rounded-field border border-line px-2 py-1 text-small text-text-2"
                        :class="{ 'hover:bg-hover': file.href }"
                        :data-chat-attachment="file.href ? '' : undefined"
                    >
                        <Icon name="attach" :size="12" />
                        <span class="max-w-[28ch] truncate">{{ file.name }}</span>
                        <template v-if="file.size">
                            <span class="text-text-3">{{ file.size }}</span>
                        </template>
                    </component>
                </template>
                <template v-if="file.mark">
                    <ItemMenuButton :mark="file.mark" :subject="file.name" />
                </template>
            </li>
        </template>
    </ul>
</template>
