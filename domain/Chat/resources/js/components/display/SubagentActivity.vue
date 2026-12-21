<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import ChatActivityItem from "../list/ChatActivityItem.vue";
import type { ChatActivityData, ChatLayoutData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The tools a subagent used, the newest first, each opening to its whole input and output.
 */

// ----------[ Setup ]----------

defineProps<{
    activity: ChatActivityData[];
    labels: Pick<ChatLayoutData, "inputLabel" | "outputLabel" | "noOutputText">;
}>();
</script>

<template>
    <TitledSection :title="translate('chat.frontend.display.subagent_activity.title')" :level="3" compact is-inset>
        <template v-if="activity.length === 0">
            <p class="px-6 text-body text-text-3">{{ translate("chat.frontend.display.subagent_activity.none") }}</p>
        </template>
        <template v-else>
            <ol class="border-t border-line" data-chat-activity>
                <template v-for="line in activity" :key="line.key">
                    <ChatActivityItem :line="line" :labels="labels" />
                </template>
            </ol>
        </template>
    </TitledSection>
</template>
