<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import ActionCard from "@components/list/ActionCard.vue";
import { translate } from "@shared/translate";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The programs to sign in to, one card each with who signs you in; a press chooses it.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
}>();

const emit = defineEmits<{
    choose: [provider: string];
}>();
</script>

<template>
    <nav class="flex gap-3 max-[760px]:flex-col" :aria-label="dialog.providerLabel" data-program-cards>
        <template v-for="choice in dialog.providers" :key="choice.value">
            <ActionCard
                stacked
                :title="choice.mark.label"
                :line="translate('agents.frontend.account_cards.sign_in_with', { company: choice.company })"
                @click="emit('choose', choice.value)"
            >
                <template #mark><DriverIcon :mark="choice.mark" :size="18" /></template>
            </ActionCard>
        </template>
    </nav>
</template>
