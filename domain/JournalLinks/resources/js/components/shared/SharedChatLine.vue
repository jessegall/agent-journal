<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";
import type { SharedChatData } from "@generated/types/journallinks";
import { dayName, messageTime } from "@shared/format";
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

const moment = computed(() => {
    if (props.chat.endedAt) return messageTime(props.chat.endedAt, now.value);
    if (!props.chat.endsAt) return null;

    return translate("journal-links.frontend.shared.ends", { date: dayName(props.chat.endsAt, now.value) });
});

const state = computed(() => [props.chat.state, moment.value].filter(Boolean).join(" · "));
</script>

<template>
    <SettingsBand
        class="grid min-h-15 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-0.5 py-2.5 text-body text-text-2 @2xl/page:grid-cols-[38%_18%_14%_minmax(0,1fr)_auto]"
        data-shared-chat
    >
        <div class="min-w-0">
            <b class="block truncate font-medium" :class="chat.endedAt ? 'text-text-3' : 'text-text'">
                {{ chat.name }}
            </b>
            <small class="block truncate text-field text-text-3">{{ chat.journal }}</small>
        </div>
        <span class="hidden @2xl/page:block">{{ chat.invitedBy }}</span>
        <span class="hidden @2xl/page:block">{{ chat.agents }}</span>
        <span class="col-start-1 text-field @2xl/page:hidden">{{ chat.invitedBy }} · {{ chat.agents }}</span>
        <StateBadge class="col-start-1 @2xl/page:col-start-auto" :label="state" :tone="chat.tone" is-quiet />
        <template v-if="chat.again">
            <PageActionButton
                class="col-start-2 row-start-1 @2xl/page:col-start-auto @2xl/page:row-start-auto"
                :action="chat.again"
                data-invite-again
            />
        </template>
        <template v-if="chat.leave">
            <PageActionButton
                class="col-start-2 row-start-1 @2xl/page:col-start-auto @2xl/page:row-start-auto"
                :action="chat.leave"
                is-outlined
                data-leave-chat
            />
        </template>
    </SettingsBand>
</template>
