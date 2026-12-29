<script setup lang="ts">
import { translate } from "@shared/translate";
import type { BulkReceiverData } from "@generated/types/chat";
import TalkMember from "./TalkMember.vue";
import TalkOpenLink from "./TalkOpenLink.vue";

/**
 * The agents a message went to at once, flush under each other: who each is, how far the message came, and the way to
 * the talk with it.
 */

// ----------[ Setup ]----------

defineProps<{
    receivers: BulkReceiverData[];
}>();
</script>

<template>
    <ul :aria-label="translate('chat.frontend.list.bulk_message.receivers')" data-bulk-receivers>
        <template v-for="{ messageId, author, delivery, href } in receivers" :key="messageId">
            <li
                class="flex min-h-9 items-center gap-2 border-t border-line px-3 text-small text-text-3 pointer-coarse:min-h-11"
                data-bulk-receiver
                :data-state="delivery.state"
            >
                <TalkMember :name="author.name" :author="author" />
                <span class="ml-auto flex-none" data-bulk-receiver-state>{{ delivery.label }}</span>
                <TalkOpenLink :href="href" :name="author.name" />
            </li>
        </template>
    </ul>
</template>
