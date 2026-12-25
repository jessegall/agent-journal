<script setup lang="ts">
import Checkbox from "@components/form/Checkbox.vue";
import type { LimitedChatData } from "@generated/types/integrations";

/**
 * An older chat with a tick and the name of its project.
 */

// ----------[ Setup ]----------

defineProps<{
    chat: LimitedChatData;
}>();

const chosenIds = defineModel<string[]>({ required: true });
</script>

<template>
    <li>
        <label class="flex items-center gap-2 py-2 text-field max-mobile:py-3" :data-limit-chat="chat.key">
            <Checkbox v-model="chosenIds" :value="chat.key" />
            <span class="min-w-0 flex-1 truncate">{{ chat.name }}</span>
            <template v-if="chat.project">
                <span class="max-w-1/2 flex-none truncate text-small text-text-3">{{ chat.project }}</span>
            </template>
        </label>
    </li>
</template>
