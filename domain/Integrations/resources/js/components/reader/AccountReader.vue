<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import type { IntegrationShowPage } from "@generated/types/integrations";
import AccountChats from "./AccountChats.vue";
import AccountFacts from "./AccountFacts.vue";
import AccountRequests from "./AccountRequests.vue";
import UpdateQuestion from "./UpdateQuestion.vue";
import UpdateSwitch from "./UpdateSwitch.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * An account of a service the journal comes with: its facts and its imports, and for its user what it is in chats.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<IntegrationShowPage, "reader" | "chats">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <template v-if="chats">
                <div class="flex flex-col gap-7 pt-5 pb-7">
                    <template v-if="chats.updates?.isRequested">
                        <UpdateQuestion :updates="chats.updates" />
                    </template>
                    <AccountFacts :chats="chats" />
                    <AccountRequests :chats="chats" />
                    <AccountChats :chats="chats" />
                    <template v-if="chats.updates">
                        <UpdateSwitch :updates="chats.updates" />
                    </template>
                </div>
            </template>
        </template>
    </RecordReader>
</template>
