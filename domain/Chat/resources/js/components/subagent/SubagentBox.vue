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
import { titleBeside } from "./subagentTitle";

/**
 * What an agent and its subagent wrote each other: the messages meanwhile with the newest in full, or the
 * report. How the subagent is doing stands at its start. It hangs on the text of the agent by a branch, so it never looks like an agent in another chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    state: SubagentStateData | null;
    title: string | null;
    isLast: boolean;
}>();

// ----------[ Computed ]----------

const entry = computed(() => props.entries.at(-1)!);
const earlier = computed(() => props.entries.slice(0, -1));
const message = computed(() => entry.value.subagentMessage!);
const isReport = computed(() => message.value.type === "report");

const spokenName = computed(() => {
    const { type, name, isBySubagent } = message.value;

    if (type === "report") return translate("chat.frontend.list.subagent.report_of", { name });
    if (isBySubagent) return translate("chat.frontend.list.subagent.message_of", { name });

    return translate("chat.frontend.list.subagent.message_to", { name });
});

/** What is known of the message: how many files the work changed, that it still waits for the subagent, or was read. */
const footer = computed((): { icon: IconName; text: string; look: string } => {
    if (message.value.changes) return { icon: "tick", text: message.value.changes, look: "[&_svg]:text-tone-good" };

    if (props.state?.status === "starting" && !message.value.isBySubagent) {
        return { icon: "clock", text: translate("chat.frontend.list.subagent.delivered"), look: "" };
    }

    return { icon: "tick", text: translate("chat.frontend.list.subagent.read"), look: "" };
});
</script>

<template>
    <article
        class="subagent-box relative ml-4.5 w-[calc(100%-18px)] max-w-120 rounded-card border border-border-2 bg-bg px-3 pt-[9px] pb-2 text-text-2 @min-[520px]:ml-6 @min-[520px]:w-[calc(100%-24px)]"
        :class="[`subagent-box-${message.type}`, { 'subagent-box-last': isLast }]"
        :aria-label="spokenName"
        data-subagent-box
        :data-type="message.type"
    >
        <SubagentHead :entry="entry" :title="titleBeside(message.name, title)" />
        <h4 v-if="isReport" class="mt-1.5 text-field font-semibold text-text">
            {{ translate("chat.frontend.list.subagent.report") }}
        </h4>
        <SubagentEarlier v-if="earlier.length > 0" :entries="earlier" />
        <SubagentText v-if="entry.text" :key="entry.id" :entry="entry" />
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
            <IconText :icon="footer.icon" :size="13" :text="footer.text" :class="footer.look" data-subagent-footer />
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

@container (min-width: 520px) {
    .subagent-box {
        --branch: 17px;
    }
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

.subagent-box-message::before,
.subagent-box-job::before {
    top: -14px;
    bottom: -14px;
    border-left-width: 1.5px;
}

.subagent-box-message::after,
.subagent-box-job::after {
    top: 17px;
    border-top-width: 1.5px;
}

.subagent-box-message.subagent-box-last::before {
    bottom: calc(100% - 17px);
}

.subagent-box-report::before {
    top: 17px;
    bottom: -14px;
    border-top-width: 1.5px;
    border-left-width: 1.5px;
    border-top-left-radius: 9px;
}

.subagent-box-report.subagent-box-last::before {
    top: -14px;
    bottom: calc(100% - 17px);
    border-top-width: 0;
    border-top-left-radius: 0;
}

.subagent-box-report.subagent-box-last::after {
    top: 17px;
    border-top-width: 1.5px;
}
</style>
