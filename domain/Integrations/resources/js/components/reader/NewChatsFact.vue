<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import { translate } from "@shared/translate";
import type { AccountChatsData } from "@generated/types/integrations";
import AccessControl from "../access/AccessControl.vue";

/**
 * What an account is in a chat that starts from now on, with the control that changes it.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();

const LABEL = translate("integrations.frontend.overview.new_chats");
</script>

<template>
    <FactItem :term="LABEL">
        <AccessControl :label="LABEL" :choices="chats.choices" data-new-chats />
    </FactItem>
</template>
