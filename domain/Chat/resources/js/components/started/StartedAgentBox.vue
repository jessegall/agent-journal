<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconText from "@components/text/IconText.vue";
import { translate } from "@shared/translate";
import type { WorkMessageEntryData, StartedAgentStateData } from "@generated/types/chat";
import StartedAgentEarlier from "./StartedAgentEarlier.vue";
import StartedAgentHead from "./StartedAgentHead.vue";
import StartedAgentText from "./StartedAgentText.vue";
import QuoteCardButton from "../conversation/QuoteCardButton.vue";

/**
 * What an agent and its child wrote each other, as a card of its own between the agent's texts: the messages
 * meanwhile with the newest in full, or the report.
 */

// ----------[ Types ]----------

type Footer = { icon: IconName; size: number; text: string; look: string };

// ----------[ Setup ]----------

const props = defineProps<{
    entry: WorkMessageEntryData;
    earlier: WorkMessageEntryData[];
    state: StartedAgentStateData | null;
}>();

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
    <article
        class="w-full max-w-120 rounded-[10px] bg-bg-2 px-3 pt-[9px] pb-2 text-text-2"
        :aria-label="spokenName"
        data-started-agent-box
        :data-type="message.type"
    >
        <StartedAgentHead :entry="entry" />
        <template v-if="isReport">
            <h4 class="mt-1.5 text-body leading-[1.4] font-semibold text-text">
                {{ translate("chat.frontend.list.started_agent.report") }}
            </h4>
        </template>
        <template v-if="earlier.length > 0">
            <StartedAgentEarlier :entries="earlier" />
        </template>
        <template v-if="entry.text">
            <StartedAgentText :key="entry.id" :class="{ 'text-text': isReport || isQuestion }" :entry="entry" />
        </template>
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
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
            <span class="ml-auto"><QuoteCardButton :quote="entry.quote" :subject="message.name" /></span>
            <Link
                :href="entry.href"
                preserve-scroll
                preserve-state
                class="-mr-1.5 flex h-6 flex-none items-center gap-0.5 rounded-control pr-1 pl-1.5 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :aria-label="translate('chat.frontend.list.started_agent.open_named', { name: message.name })"
                data-started-agent-open
            >
                {{ translate("core.frontend.words.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </footer>
    </article>
</template>
