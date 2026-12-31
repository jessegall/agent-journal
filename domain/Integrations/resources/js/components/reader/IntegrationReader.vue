<script setup lang="ts">
import { computed } from "vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { IntegrationShowPage } from "@generated/types/integrations";
import AccountChats from "./AccountChats.vue";
import AccountSkills from "./AccountSkills.vue";
import IntegrationFacts from "./IntegrationFacts.vue";
import OverviewActions from "./OverviewActions.vue";
import OverviewCalls from "./OverviewCalls.vue";
import OverviewHistory from "./OverviewHistory.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A described integration beside the integrations: its facts, its actions, its history with Undo and its last calls, all
 * in one column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<IntegrationShowPage, "reader" | "overview" | "chats" | "skills">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const titled = computed(() => ({ ...props.reader, fields: [], sections: [] }));
const additions = computed(() => ({ ...props.recordAdditions, fields: [], sections: [] }));
</script>

<template>
    <RecordReader :reader="titled" v-bind="partsOf(props)" :record-additions="additions">
        <template #main>
            <template v-if="overview">
                <div class="flex flex-col gap-7 pt-5 pb-7">
                    <IntegrationFacts :overview="overview" :chats="chats" />
                    <template v-if="chats">
                        <AccountChats :chats="chats" />
                    </template>
                    <template v-if="skills">
                        <AccountSkills :skills="skills" />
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
