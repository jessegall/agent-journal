<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The button that starts a new chat, under the reason the last try was refused.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    refusal?: string;
    pending: boolean;
    disabled: boolean;
}>();
</script>

<template>
    <template v-if="refusal">
        <FieldNote tone="error" class="flex items-center gap-1.5" role="alert" data-new-chat-refusal>
            <Icon name="alert" :size="14" />
            {{ refusal }}
        </FieldNote>
    </template>
    <div class="flex" data-new-chat-actions>
        <PrimaryButton type="submit" :pending="pending" :disabled="disabled" data-new-chat-start>
            {{ label }}
        </PrimaryButton>
    </div>
</template>
