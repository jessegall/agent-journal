<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { translate } from "@shared/translate";
import type { AccountChatsData } from "@generated/types/integrations";
import AccountChatLine from "./AccountChatLine.vue";

/**
 * The chats that use an account, each with what its agents may do; only the chat itself changes that, so a line opens it.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();
</script>

<template>
    <TitledSection
        :title="translate('integrations.frontend.overview.used_in')"
        :count="chats.count"
        is-inset
        data-account-chats
    >
        <ul class="m-0 list-none p-0">
            <template v-for="line in chats.lines" :key="line.key">
                <AccountChatLine :line="line" />
            </template>
        </ul>
    </TitledSection>
</template>
