<script setup lang="ts">
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The repository a new chat opens for its agents, under the field of the chat, with the switch that keeps it closed.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();

const isOpened = defineModel<boolean>({ required: true });
</script>

<template>
    <div class="flex items-center gap-2 px-1 text-small text-text-2" data-new-chat-repository>
        <Icon name="connections" :size="14" class="flex-none text-text-3" />
        <span class="min-w-0 truncate" :class="{ 'text-text-3': !isOpened }">{{ name }}</span>
        <Toggle v-model="isOpened" :label="translate('chat.frontend.new_chat.repository', { name })" />
    </div>
</template>
