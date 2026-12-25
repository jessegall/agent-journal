<script setup lang="ts">
import { computed } from "vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { IntegrationShowPage } from "@generated/types/integrations";
import AccountChats from "./AccountChats.vue";
import IntegrationFacts from "./IntegrationFacts.vue";
import OverviewActions from "./OverviewActions.vue";
import OverviewCalls from "./OverviewCalls.vue";
import OverviewHistory from "./OverviewHistory.vue";

/**
 * A described integration beside the integrations: its facts, its actions, its history with Undo and its last calls, all
 * in one column.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<IntegrationShowPage, "reader" | "overview" | "chats">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const titled = computed(() => ({ ...props.reader, fields: [], sections: [] }));
</script>

<template>
    <RecordReader :reader="titled">
        <template #main>
            <template v-if="overview">
                <div class="flex flex-col gap-7 pt-5 pb-7">
                    <IntegrationFacts :overview="overview" :chats="chats" />
                    <template v-if="chats">
                        <AccountChats :chats="chats" />
                    </template>
                    <OverviewActions :overview="overview" />
                    <OverviewHistory :overview="overview" />
                    <template v-if="overview.callCount > 0">
                        <OverviewCalls :overview="overview" />
                    </template>
                </div>
            </template>
        </template>
    </RecordReader>
</template>
