<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { ChatRepositoryLineData } from "@generated/types/integrations";

/**
 * One repository on the list of a chat, with a cross that takes it off, and Undo once it was.
 */

// ----------[ Setup ]----------

defineProps<{
    repository: ChatRepositoryLineData;
    isRemoved: boolean;
}>();

defineEmits<{
    remove: [];
    undo: [];
    ask: [];
}>();
</script>

<template>
    <li class="flex min-h-10 items-center gap-2 py-1.5 pr-1.5 pl-3.5" :data-chat-repository="repository.key">
        <span class="min-w-0 flex-1">
            <span class="block truncate text-field text-text-2" :class="{ 'line-through opacity-60': isRemoved }">
                <span>{{ repository.owner }}</span>
                <b class="font-medium text-text">{{ repository.name }}</b>
            </span>
            <template v-if="repository.line">
                <span class="block truncate text-small text-text-3">{{ repository.line }}</span>
            </template>
        </span>
        <template v-if="isRemoved">
            <span class="flex-none text-small text-text-3">
                {{ translate("integrations.frontend.chat_panel.removed") }}
            </span>
            <SecondaryButton size="small" data-undo-remove @click="$emit('undo')">
                {{ translate("integrations.frontend.chat_panel.undo") }}
            </SecondaryButton>
        </template>
        <template v-else>
            <template v-if="repository.note">
                <span class="flex-none text-small text-text-3" :class="{ 'pr-2': !repository.remove }">
                    {{ repository.note }}
                </span>
            </template>
            <template v-if="repository.ask">
                <SecondaryButton size="small" data-ask-repository @click="$emit('ask')">
                    {{ repository.ask.label }}
                </SecondaryButton>
            </template>
            <template v-if="repository.remove">
                <IconButton
                    icon="close"
                    size="sm"
                    :label="repository.remove.label"
                    data-remove-repository
                    @click="$emit('remove')"
                />
            </template>
        </template>
    </li>
</template>
