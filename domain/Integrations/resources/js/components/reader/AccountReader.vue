<script setup lang="ts">
import FactList from "@components/list/FactList.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { IntegrationShowPage } from "@generated/types/integrations";
import AccountChats from "./AccountChats.vue";
import AccountRequests from "./AccountRequests.vue";
import NewChatsFact from "./NewChatsFact.vue";

/**
 * An account of a service the journal comes with: its facts and its imports, and for its user what it is in chats.
 */

// ----------[ Setup ]----------

defineProps<Pick<IntegrationShowPage, "reader" | "chats">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader">
        <template #main>
            <template v-if="chats">
                <div class="flex flex-col gap-7 pt-5 pb-7">
                    <FactList fixed-terms class="items-center px-6">
                        <NewChatsFact :chats="chats" />
                    </FactList>
                    <AccountRequests :chats="chats" />
                    <AccountChats :chats="chats" />
                </div>
            </template>
        </template>
    </RecordReader>
</template>
