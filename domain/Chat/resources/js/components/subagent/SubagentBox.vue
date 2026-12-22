<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconText from "@components/text/IconText.vue";
import { translate } from "@shared/translate";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentEarlier from "./SubagentEarlier.vue";
import SubagentHead from "./SubagentHead.vue";
import SubagentText from "./SubagentText.vue";

/**
 * What an agent and its subagent wrote each other: the messages meanwhile with the newest in full, or the report. It
 * hangs on the thread of the agent's texts by a branch: a message runs along it, a report leads back to it.
 */

// ----------[ Types ]----------

type Footer = { icon: IconName; size: number; text: string; look: string };

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    state: SubagentStateData | null;
}>();

// ----------[ Computed ]----------

const entry = computed(() => props.entries.at(-1)!);
const earlier = computed(() => props.entries.slice(0, -1));
const message = computed(() => entry.value.subagentMessage!);
const isReport = computed(() => message.value.type === "report");
const isQuestion = computed(() => entry.value.requestsAnswer === true);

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

    return { icon: "tick", size: 13, text: translate("chat.frontend.list.subagent.read"), look: "" };
});
</script>

<template>
    <article
        class="subagent-box relative ml-4.5 w-[calc(100%-18px)] max-w-120 rounded-[10px] border bg-bg px-3 pt-[9px] pb-2 text-text-2 @min-[400px]:ml-6 @min-[400px]:w-[calc(100%-24px)]"
        :class="[
            isReport ? 'subagent-box-report border-border-3' : 'subagent-box-message border-border-2',
            { 'subagent-box-question': isQuestion },
        ]"
        :aria-label="spokenName"
        data-subagent-box
        :data-type="message.type"
    >
        <SubagentHead :entry="entry" />
        <h4 v-if="isReport" class="mt-1.5 text-body leading-[1.4] font-semibold text-text">
            {{ translate("chat.frontend.list.subagent.report") }}
        </h4>
        <SubagentEarlier v-if="earlier.length > 0" :entries="earlier" />
        <SubagentText
            v-if="entry.text"
            :key="entry.id"
            :class="{ 'text-text': isReport || isQuestion }"
            :entry="entry"
        />
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
            <IconText
                v-if="footer"
                :icon="footer.icon"
                :size="footer.size"
                :text="footer.text"
                :class="footer.look"
                data-subagent-footer
            />
            <span v-else class="inline-flex min-w-0 items-center gap-1.5 text-text-2" data-subagent-footer>
                <i class="size-1.5 flex-none rounded-full bg-tone-warn motion-safe:animate-pulse" />
                {{ translate("chat.frontend.list.message.answer_requested") }}
            </span>
            <Link
                :href="entry.href!"
                preserve-scroll
                preserve-state
                class="-mr-1.5 ml-auto flex h-6 flex-none items-center gap-0.5 rounded-control pr-1 pl-1.5 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :aria-label="translate('chat.frontend.list.subagent.open_named', { name: message.name })"
                data-subagent-open
            >
                {{ translate("chat.frontend.list.subagent.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </footer>
    </article>
</template>

<style>
.subagent-box {
    --branch: 13px;
}

@container (min-width: 400px) {
    .subagent-box {
        --branch: 17px;
    }
}

.subagent-box-question {
    border-color: color-mix(in srgb, var(--tone-warn) 45%, var(--line));
}

.subagent-box::before,
.subagent-box::after {
    content: "";
    position: absolute;
    left: calc(-1 * var(--branch));
    width: calc(var(--branch) - 1px);
    border: 0 solid var(--border-3);
    pointer-events: none;
}

.subagent-box-message::before {
    top: -9px;
    bottom: -9px;
    border-left-width: 1.5px;
}

.subagent-box-message::after {
    top: 17px;
    border-top-width: 1.5px;
}

.subagent-box-report::before {
    top: 17px;
    bottom: -11px;
    border-top-width: 1.5px;
    border-left-width: 1.5px;
    border-top-left-radius: 9px;
}
</style>
