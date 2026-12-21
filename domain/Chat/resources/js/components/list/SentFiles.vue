<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { pictureOf } from "../../sentImages";

/**
 * The files of a message on its way: a picture from the browser's own copy, any other file by its name.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: File[];
}>();

// ----------[ Computed ]----------

const shownFiles = computed(() => props.files.map((file) => ({ name: file.name, picture: pictureOf(file) })));
</script>

<template>
    <ul class="mb-1 flex flex-wrap gap-1.5" data-chat-sent-files>
        <template v-for="(file, index) in shownFiles" :key="index">
            <li class="inline-flex items-center">
                <template v-if="file.picture">
                    <img
                        :src="file.picture"
                        :alt="file.name"
                        class="block max-h-60 max-w-full rounded-field border border-line object-contain"
                    />
                </template>
                <template v-else>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-field border border-line px-2 py-1 text-small text-text-2"
                    >
                        <Icon name="attach" :size="12" />
                        <span class="max-w-[28ch] truncate">{{ file.name }}</span>
                    </span>
                </template>
            </li>
        </template>
    </ul>
</template>
