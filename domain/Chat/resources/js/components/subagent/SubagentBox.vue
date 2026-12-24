<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconText from "@components/text/IconText.vue";
import { translate } from "@shared/translate";
import type { SubagentMessageEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentEarlier from "./SubagentEarlier.vue";
import SubagentHead from "./SubagentHead.vue";
import SubagentText from "./SubagentText.vue";

/**
 * What an agent and its subagent wrote each other, as a card of its own between the agent's texts: the messages
 * meanwhile with the newest in full, or the report.
 */

// ----------[ Types ]----------

type Footer = { icon: IconName; size: number; text: string; look: string };

// ----------[ Setup ]----------

const props = defineProps<{
    entry: SubagentMessageEntryData;
    earlier: SubagentMessageEntryData[];
    state: SubagentStateData | null;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);
const isReport = computed(() => message.value.type === "report");
const isQuestion = computed(() => props.entry.requestsAnswer);

const spokenName = computed(() => {
    const { type, name, isBySubagent } = message.value;

    if (type === "report") return translate("chat.frontend.list.subagent.report_of", { name });
    if (isBySubagent) return translate("chat.frontend.list.subagent.message_of", { name });

    return translate("chat.frontend.list.subagent.message_to", { name });
});

const footer = computed((): Footer | null => {
    if (isQuestion.value) return null;

    if (message.value.changes) {
        return { icon: "tick", size: 13, text: message.value.changes, look: "[&_svg]:text-tone-good" };
    }

    if (props.state?.status === "starting" && !message.value.isBySubagent) {
        return { icon: "clock", size: 12, text: translate("chat.frontend.list.subagent.delivered"), look: "" };
    }

    return null;
});
</script>

<template>
    <article
        class="w-full max-w-120 rounded-[10px] bg-bg-2 px-3 pt-[9px] pb-2 text-text-2"
        :aria-label="spokenName"
        data-subagent-box
        :data-type="message.type"
    >
        <SubagentHead :entry="entry" />
        <template v-if="isReport">
            <h4 class="mt-1.5 text-body leading-[1.4] font-semibold text-text">
                {{ translate("chat.frontend.list.subagent.report") }}
            </h4>
        </template>
        <template v-if="earlier.length > 0">
            <SubagentEarlier :entries="earlier" />
        </template>
        <template v-if="entry.text">
            <SubagentText :key="entry.id" :class="{ 'text-text': isReport || isQuestion }" :entry="entry" />
        </template>
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
            <template v-if="footer">
                <IconText
                    :icon="footer.icon"
                    :size="footer.size"
                    :text="footer.text"
                    :class="footer.look"
                    data-subagent-footer
                />
            </template>
            <template v-else-if="isQuestion">
                <span class="inline-flex min-w-0 items-center gap-1.5 text-text-2" data-subagent-footer>
                    <i class="size-1.5 flex-none rounded-full bg-tone-warn motion-safe:animate-pulse" />
                    {{ translate("chat.frontend.list.message.answer_requested") }}
                </span>
            </template>
            <Link
                :href="entry.href"
                preserve-scroll
                preserve-state
                class="-mr-1.5 ml-auto flex h-6 flex-none items-center gap-0.5 rounded-control pr-1 pl-1.5 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :aria-label="translate('chat.frontend.list.subagent.open_named', { name: message.name })"
                data-subagent-open
            >
                {{ translate("core.frontend.words.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </footer>
    </article>
</template>
