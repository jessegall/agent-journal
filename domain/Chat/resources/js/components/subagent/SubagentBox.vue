<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ChatEntryData, SubagentStateData } from "@generated/types/chat";
import SubagentEarlier from "./SubagentEarlier.vue";
import SubagentHead from "./SubagentHead.vue";
import SubagentStateLine from "./SubagentStateLine.vue";
import SubagentText from "./SubagentText.vue";
import { titleBeside } from "./subagentTitle";

/**
 * What an agent and its subagent wrote each other: the job, the messages meanwhile with the newest in full, or the
 * report. It hangs on the text of the agent by a branch, so it never looks like an agent in another chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatEntryData[];
    state: SubagentStateData | null;
    title: string | null;
}>();

// ----------[ Computed ]----------

const entry = computed(() => props.entries.at(-1)!);
const earlier = computed(() => props.entries.slice(0, -1));
const message = computed(() => entry.value.subagentMessage!);
const isJob = computed(() => message.value.type === "job");
const isEnd = computed(() => message.value.type === "end");

const spokenName = computed(() => {
    const { type, name, isBySubagent } = message.value;

    if (type === "job") return translate("chat.frontend.list.subagent.job", { name });
    if (type !== "message") return translate("chat.frontend.list.subagent.report_of", { name });
    if (isBySubagent) return translate("chat.frontend.list.subagent.message_of", { name });

    return translate("chat.frontend.list.subagent.message_to", { name });
});

const heading = computed(() => {
    if (message.value.type === "report") return translate("chat.frontend.list.subagent.report");

    return isJob.value ? titleBeside(message.value.name, message.value.title) : null;
});
</script>

<template>
    <article
        class="subagent-box relative ml-4.5 w-[calc(100%-18px)] max-w-120 rounded-card border border-border-2 bg-bg px-3 pt-[9px] pb-2 text-text-2 @min-[520px]:ml-6 @min-[520px]:w-[calc(100%-24px)]"
        :class="`subagent-box-${message.type}`"
        :aria-label="spokenName"
        data-subagent-box
        :data-type="message.type"
    >
        <SubagentHead :entry="entry" :title="isJob ? null : titleBeside(message.name, title)" :is-name-whole="isJob" />
        <h4 v-if="heading" class="mt-1.5 text-field font-semibold [overflow-wrap:anywhere] text-text">{{ heading }}</h4>
        <SubagentEarlier v-if="earlier.length > 0" :entries="earlier" />
        <SubagentText v-if="entry.text && !isEnd" :key="entry.id" :entry="entry" />
        <footer class="mt-1 flex min-h-6 items-center gap-2 text-small text-text-3">
            <template v-if="isEnd">
                <span class="flex items-center gap-1.5" data-subagent-end>
                    <Icon name="stop" :size="12" class="flex-none" />
                    {{ entry.text }}
                </span>
            </template>
            <template v-else><SubagentStateLine :state="state" /></template>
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

.subagent-box-job::before {
    top: -14px;
    height: 32px;
    border-bottom-width: 1.5px;
    border-left-width: 1.5px;
    border-bottom-left-radius: 9px;
}

.subagent-box-message::before {
    top: -12px;
    bottom: -12px;
    border-left-width: 1.5px;
}

.subagent-box-message::after {
    top: 17px;
    border-top-width: 1.5px;
}

.subagent-box-report::before,
.subagent-box-end::before {
    top: 17px;
    bottom: -14px;
    border-top-width: 1.5px;
    border-left-width: 1.5px;
    border-top-left-radius: 9px;
}
</style>
