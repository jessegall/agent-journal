<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import TalkMember from "./TalkMember.vue";
import type { TalkMemberProps } from "./talkMembers";

/**
 * The line above what agents wrote each other: who wrote to whom and when. The small one stands in a box of a few lines.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    from: TalkMemberProps;
    to: TalkMemberProps;
    at: string;
    isSmall?: boolean;
}>();

// ----------[ Computed ]----------

const time = computed(() => clockTime(props.at));
</script>

<template>
    <header
        class="flex min-w-0 items-center gap-1.5 text-text-3"
        :class="isSmall ? 'h-4.5 text-badge' : 'min-h-4.5 text-small'"
    >
        <TalkMember v-bind="from" />
        <Icon name="arrow" :size="12" class="flex-none text-text-4" />
        <span class="sr-only">{{ translate("chat.frontend.list.agent_message.to") }}</span>
        <TalkMember v-bind="to" :is-quiet="isSmall" />
        <time class="ml-auto flex-none pl-2 tabular-nums" :class="isSmall ? 'text-meta' : 'text-badge'" :datetime="at">
            {{ time }}
        </time>
    </header>
</template>
