<script setup lang="ts">
import { computed } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import IconText from "@components/text/IconText.vue";
import { translate } from "@shared/translate";
import type { WorkMessageEntryData, StartedAgentStateData } from "@generated/types/chat";
import StartedAgentEarlier from "./StartedAgentEarlier.vue";
import StartedAgentHead from "./StartedAgentHead.vue";
import TalkCard from "../display/TalkCard.vue";
import TalkOpenLink from "../talk/TalkOpenLink.vue";
import TalkQuote from "../talk/TalkQuote.vue";
import TalkText from "../talk/TalkText.vue";

/**
 * What an agent and its child wrote each other, as a card of its own between the agent's texts: the messages
 * meanwhile with the newest in full, or the report. An answer to a message that went to several agents names that one.
 */

// ----------[ Types ]----------

type Footer = { icon: IconName; size: number; text: string; look: string };

// ----------[ Setup ]----------

const props = defineProps<{
    entry: WorkMessageEntryData;
    earlier: WorkMessageEntryData[];
    state: StartedAgentStateData | null;
}>();

const SHOWN_LINES: Partial<Record<WorkMessageEntryData["message"]["type"], number>> = {
    report: 4,
    message: 6,
};

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
const isReport = computed(() => message.value.type === "report");
const isQuestion = computed(() => props.entry.requestsAnswer);

const spokenName = computed(() => {
    const { type, name, isByAssignee } = message.value;

    if (type === "report") return translate("chat.frontend.list.started_agent.report_from", { name });
    if (isByAssignee) return translate("chat.frontend.list.started_agent.message_from", { name });

    return translate("chat.frontend.list.started_agent.message_to", { name });
});

const footer = computed((): Footer | null => {
    if (isQuestion.value) return null;

    if (message.value.changes) {
        return { icon: "tick", size: 13, text: message.value.changes, look: "[&_svg]:text-tone-good" };
    }

    if (props.state?.status === "starting" && !message.value.isByAssignee) {
        return { icon: "clock", size: 12, text: translate("chat.frontend.list.started_agent.delivered"), look: "" };
    }

    return null;
});
</script>

<template>
    <TalkCard
        :quote="entry.quote"
        :subject="message.name"
        :aria-label="spokenName"
        data-started-agent-box
        :data-type="message.type"
    >
        <template #head><StartedAgentHead :entry="entry" /></template>
        <template v-if="isReport">
            <h4 class="mt-1.5 text-body leading-[1.4] font-semibold text-text">
                {{ translate("chat.frontend.list.started_agent.report") }}
            </h4>
        </template>
        <template v-if="entry.answered">
            <TalkQuote :message="entry.answered" data-started-agent-answered />
        </template>
        <template v-if="earlier.length > 0">
            <StartedAgentEarlier :entries="earlier" />
        </template>
        <template v-if="entry.text">
            <TalkText
                :key="entry.id"
                :class="{ 'text-text': isReport || isQuestion }"
                :entry="entry"
                :shown-lines="SHOWN_LINES[message.type]"
            />
        </template>
        <template #state>
            <template v-if="footer">
                <IconText
                    :icon="footer.icon"
                    :size="footer.size"
                    :text="footer.text"
                    :class="footer.look"
                    data-started-agent-footer
                />
            </template>
            <template v-else-if="isQuestion">
                <span class="inline-flex min-w-0 items-center gap-1.5 text-text-2" data-started-agent-footer>
                    <i class="size-1.5 flex-none rounded-full bg-tone-warn motion-safe:animate-pulse" />
                    {{ translate("chat.frontend.list.message.answer_requested") }}
                </span>
            </template>
        </template>
        <template #open>
            <TalkOpenLink :href="entry.href" :name="message.name" data-started-agent-open />
        </template>
    </TalkCard>
</template>
