<script setup lang="ts">
import { computed } from "vue";
import DeliveryTicks from "@components/feedback/DeliveryTicks.vue";
import type { CommentDeliveryData } from "@generated/types/comments";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * How far your comment has come at the agent it is for: it waits for the agent, it was delivered, or it was read and when.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    delivery: CommentDeliveryData;
}>();

// ----------[ Computed ]----------

const words = computed(() => {
    const { state, agentName: name, readAt } = props.delivery;

    if (readAt !== null) {
        return translate("comments.frontend.section.read", { name, time: dayTime(readAt, new Date()) });
    }

    return state === "waiting"
        ? translate("comments.frontend.section.waiting", { name })
        : translate("comments.frontend.section.delivered", { name });
});
</script>

<template>
    <span
        class="flex min-w-0 items-center gap-1.5 text-small text-text-3"
        role="status"
        :data-comment-delivery="delivery.state"
    >
        <DeliveryTicks :is-waiting="delivery.state === 'waiting'" :is-read="delivery.state === 'read'" />
        <span class="min-w-0 truncate">{{ words }}</span>
    </span>
</template>
