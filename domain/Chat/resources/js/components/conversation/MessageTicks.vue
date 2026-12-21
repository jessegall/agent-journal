<script setup lang="ts">
import DeliveryTicks from "@components/feedback/DeliveryTicks.vue";
import type { MessageDeliveryData } from "@generated/types/chat";

/**
 * How far your own message has come, as signs named by their words.
 */

// ----------[ Setup ]----------

defineProps<{
    delivery: MessageDeliveryData;
}>();
</script>

<template>
    <span
        class="inline-flex"
        role="img"
        :title="delivery.label"
        :aria-label="delivery.label"
        :data-chat-delivery="delivery.state"
    >
        <DeliveryTicks :is-waiting="delivery.state === 'waiting'" :is-read="delivery.isRead" />
    </span>
</template>
