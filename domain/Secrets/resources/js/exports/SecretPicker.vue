<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { SecretChoiceData } from "@generated/types/secrets";
import { translate } from "@shared/translate";
import SecretPopover from "../components/menu/SecretPopover.vue";

/**
 * A button for inside the field of a key, which chooses a saved secret in place of a typed key.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    choose: [secret: SecretChoiceData];
}>();

const LABEL = translate("secrets.frontend.picker.label");

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <SecretPopover
        v-model:open="isOpen"
        :label="LABEL"
        align="right"
        raised
        sheet-on-phone
        @choose="emit('choose', $event)"
    >
        <template #trigger="{ toggle }">
            <BaseButton
                class="inline-flex h-8 items-center gap-1.5 rounded-control px-2 text-field text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text"
                aria-haspopup="dialog"
                :aria-expanded="isOpen"
                data-pick-secret
                @click="toggle"
            >
                <Icon name="lock" :size="13" />
                {{ LABEL }}
                <Icon name="caret" :size="12" class="text-text-3" />
            </BaseButton>
        </template>
    </SecretPopover>
</template>
