<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { SharedChatData } from "@generated/types/journallinks";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * A chat shared with another journal: who invited whom, what agents may do in it, how the connection is, and leaving it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chat: SharedChatData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const state = computed(() =>
    props.chat.endedAt === null
        ? props.chat.state
        : `${props.chat.state} · ${messageTime(props.chat.endedAt, now.value)}`,
);

const invitedBy = computed(() => `${translate("journal-links.frontend.shared.invited_by")} ${props.chat.invitedBy}`);
</script>

<template>
    <div
        class="grid min-h-13.5 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-0.5 border-b border-line py-1.5 text-body text-text-2 @2xl/page:grid-cols-[38%_18%_14%_minmax(0,1fr)_auto]"
        data-shared-chat
    >
        <div class="min-w-0">
            <b class="block truncate font-medium" :class="chat.endedAt ? 'text-text-3' : 'text-text'">
                {{ chat.name }}
            </b>
            <small class="block truncate text-field text-text-3">{{ chat.journal }}</small>
        </div>
        <span class="max-@2xl/page:hidden">{{ invitedBy }}</span>
        <span class="max-@2xl/page:hidden">{{ chat.agents }}</span>
        <StateBadge :label="state" :tone="chat.tone" />
        <template v-if="chat.leave">
            <PageActionButton :action="chat.leave" is-quiet data-leave-chat />
        </template>
    </div>
</template>
