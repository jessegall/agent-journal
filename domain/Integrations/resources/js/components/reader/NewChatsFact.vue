<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import { translate } from "@shared/translate";
import type { AccountChatsData } from "@generated/types/integrations";
import AccessControl from "../access/AccessControl.vue";

/**
 * What an account is in a chat that starts from now on, with the control that changes it, which has a line of its own where
 * the reader is narrow.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();

const LABEL = translate("integrations.frontend.overview.new_chats");
</script>

<template>
    <FactItem :term="LABEL" stacks>
        <AccessControl
            :label="LABEL"
            :choices="chats.choices"
            class="@max-[480px]:flex @max-[480px]:*:flex-1 pointer-coarse:*:min-h-10"
            data-new-chats
        />
    </FactItem>
</template>
