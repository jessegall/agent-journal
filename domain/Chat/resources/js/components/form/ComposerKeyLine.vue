<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import { translate } from "@shared/translate";
import ComposerLine from "./ComposerLine.vue";

/**
 * The line above a message that holds an access key, with the ways to take the key out.
 */

// ----------[ Setup ]----------

defineProps<{
    isSavable: boolean;
}>();

const emit = defineEmits<{
    remove: [];
    save: [];
}>();
</script>

<template>
    <ComposerLine tone="danger" role="alert" data-chat-found-key>
        <span class="min-w-0 flex-1">{{ translate("chat.frontend.form.composer.key_found") }}</span>
        <GhostButton size="small" data-chat-remove-key @click.stop="emit('remove')">
            {{ translate("chat.frontend.form.composer.remove_key") }}
        </GhostButton>
        <template v-if="isSavable">
            <GhostButton size="small" data-chat-save-key @click.stop="emit('save')">
                {{ translate("chat.frontend.form.composer.save_key") }}
            </GhostButton>
        </template>
    </ComposerLine>
</template>
