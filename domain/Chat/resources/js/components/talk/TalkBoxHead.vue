<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { TalkEntryData } from "@generated/types/chat";
import TalkHead from "./TalkHead.vue";
import type { TalkMemberProps } from "./talkMembers";

/**
 * The line above a box says who wrote to whom and when. Several children are named by how many they are.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: TalkEntryData;
    several?: string;
}>();

// ----------[ Computed ]----------

const message = computed(() => props.entry.message);

const ends = computed((): { from: TalkMemberProps; to: TalkMemberProps } => {
    if (message.value.agentId === null) {
        return { from: { name: props.entry.author.name, author: props.entry.author }, to: readers() };
    }

    const agent = { name: message.value.agent.name, author: message.value.agent };
    const child = { name: props.several ?? message.value.name, isChild: true };

    return message.value.isByAssignee ? { from: child, to: agent } : { from: agent, to: child };
});

// ----------[ Methods ]----------

function readers(): TalkMemberProps {
    const [first, ...others] = message.value.readers;
    const names = message.value.readers.map(({ name }) => name);

    if (others.length < 2) return { name: names.join(", "), author: first };

    return {
        name: translate("chat.frontend.list.agent_message.and_more", { name: first.name, count: others.length }),
        author: first,
    };
}
</script>

<template>
    <TalkHead :from="ends.from" :to="ends.to" :at="entry.at" />
</template>
