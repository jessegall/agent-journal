<script setup lang="ts">
import { computed } from "vue";
import type { ChatConnectionData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { calendarDaysBetween, clockTime, dayTime } from "@shared/format";
import { useNow } from "@shared/useNow";

/**
 * The other place a chat is shared with, in the bar of the chat, with a dot and a word once the line to it is down.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    connection: ChatConnectionData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const line = computed(() => {
    if (props.connection.state === "connected") return null;
    if (props.connection.state === "ended") return translate("chat.frontend.connection.ended");

    return awayLineOf(props.connection.since);
});

// ----------[ Methods ]----------

function awayLineOf(since: string | null): string {
    if (since === null) return translate("chat.frontend.connection.away");

    if (calendarDaysBetween(new Date(since), now.value) === 0) {
        return translate("chat.frontend.connection.away_since", { time: clockTime(since) });
    }

    return `${translate("chat.frontend.connection.away")} · ${dayTime(since, now.value)}`;
}
</script>

<template>
    <span
        class="flex min-w-0 shrink items-center gap-1.5 px-1.5 text-small text-text-3"
        :data-chat-connection="connection.state"
    >
        <span class="truncate max-[760px]:hidden">{{ connection.name }}</span>
        <template v-if="line">
            <span
                aria-hidden="true"
                class="size-1.5 flex-none rounded-full"
                :class="connection.state === 'ended' ? 'bg-text-3' : 'border border-text-3'"
            />
            <span class="flex-none">{{ line }}</span>
        </template>
    </span>
</template>
