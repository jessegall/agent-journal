<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import ComposerLine from "./ComposerLine.vue";
import { translate } from "@shared/translate";

/**
 * A message that was not sent, shown beside the box while it holds something else, to put back after it or discard.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();

const emit = defineEmits<{
    putBack: [];
    discard: [];
}>();

const NOT_SENT_LABEL = translate("chat.frontend.form.refused_message.not_sent");
const PUT_BACK_LABEL = translate("chat.frontend.form.refused_message.put_back");
const DISCARD_LABEL = translate("chat.frontend.form.refused_message.discard");
</script>

<template>
    <ComposerLine tone="danger" data-chat-refused-message>
        <span class="flex-none text-danger">{{ NOT_SENT_LABEL }}</span>
        <span class="min-w-0 flex-1 truncate" v-text="text" />
        <GhostButton size="small" data-chat-put-back @click="emit('putBack')">{{ PUT_BACK_LABEL }}</GhostButton>
        <IconButton icon="close" size="xs" :label="DISCARD_LABEL" data-chat-discard-refused @click="emit('discard')" />
    </ComposerLine>
</template>
