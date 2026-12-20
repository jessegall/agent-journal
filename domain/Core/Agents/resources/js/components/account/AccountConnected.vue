<script setup lang="ts">
import Field from "@components/form/Field.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import IconTile from "@components/icon/IconTile.vue";
import NameBlock from "@components/text/NameBlock.vue";
import { translate } from "@shared/translate";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The end of adding an account: what was connected, and the account's name to change once it is known.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
    provider?: AddAccountDialogData["providers"][number];
    isNamed: boolean;
    error?: string;
}>();

const emit = defineEmits<{
    finish: [];
}>();

const name = defineModel<string>({ required: true });
</script>

<template>
    <template v-if="provider">
        <div class="flex items-center gap-3" role="status">
            <IconTile class="size-8"><DriverIcon :mark="provider.mark" :size="18" /></IconTile>
            <NameBlock>
                <template #title>
                    {{ translate("agents.frontend.account_connected.title", { provider: provider.mark.label }) }}
                </template>
                <template #subline>{{ translate("agents.frontend.account_connected.line") }}</template>
            </NameBlock>
        </div>
    </template>
    <template v-if="isNamed">
        <form data-account-name @submit.prevent="emit('finish')">
            <Field
                v-model="name"
                :label="dialog.nameLabel"
                :hint="translate('agents.frontend.account_connected.name_hint')"
                :error="error"
            />
        </form>
    </template>
</template>
