<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { translate } from "@shared/translate";
import type { AccountChatsData } from "@generated/types/integrations";
import NewChatsFact from "./NewChatsFact.vue";

/**
 * What an account is in new chats, and that its service is off while an owner turned that off for the whole journal.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();
</script>

<template>
    <FactList fixed-terms class="items-center px-6">
        <template v-if="chats.notice">
            <FactItem :term="translate('integrations.frontend.overview.service')" data-service-off>
                {{ chats.notice }}
            </FactItem>
        </template>
        <NewChatsFact :chats="chats" />
    </FactList>
</template>
