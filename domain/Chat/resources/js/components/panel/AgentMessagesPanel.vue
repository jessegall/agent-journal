<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { AgentMessagesData } from "@generated/types/chat";
import { isMessage } from "../../chatEntries";
import { useOpenedMessage } from "../../composables/useOpenedMessage";
import AgentTalk from "../talk/AgentTalk.vue";

/**
 * The panel beside a chat that shows what its agent and other agents write to each other, opened at the message whose
 * card was pressed. It is only read here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agentMessages?: AgentMessagesData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");

// ----------[ Computed ]----------

const messages = computed(() => (props.agentMessages?.entries.items ?? []).filter(isMessage));

// ----------[ Composables ]----------

const { litId } = useOpenedMessage(list, () => messages.value.map(({ id }) => id));
</script>

<template>
    <template v-if="agentMessages">
        <RecordReader :reader="agentMessages.reader">
            <template #main>
                <div ref="list" data-agent-messages>
                    <AgentTalk :entries="messages" :own-actor-ids="agentMessages.ownActorIds" :lit-id="litId" />
                </div>
            </template>
        </RecordReader>
    </template>
</template>
