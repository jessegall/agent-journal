<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import type { SecretChoiceData } from "@generated/types/secrets";
import { translate } from "@shared/translate";
import SecretPopover from "./SecretPopover.vue";

/**
 * The lock of a message field, which puts a secret in the message as its token. With a key that stands in the message it
 * opens on a new secret, which takes the place of that key.
 */

// ----------[ Setup ]----------

defineProps<{
    foundKey?: string | null;
}>();

const emit = defineEmits<{
    insert: [token: string];
}>();

const open = defineModel<boolean>("open", { default: false });

const LABEL = translate("secrets.frontend.menu.label");
const ICON_SIZE = 17;

// ----------[ Methods ]----------

function insert(secret: SecretChoiceData): void {
    emit("insert", secret.token);
}
</script>

<template>
    <SecretPopover v-model:open="open" :label="LABEL" :found-key="foundKey" side="above" @choose="insert">
        <template #trigger="{ toggle }">
            <IconButton
                icon="lock"
                size="lg"
                :icon-size="ICON_SIZE"
                :label="LABEL"
                haspopup="dialog"
                :expanded="open"
                data-insert-secret
                @click="toggle"
            />
        </template>
    </SecretPopover>
</template>
