<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { MessageDeliveryData } from "@generated/types/chat";

/**
 * How far your own message has come, as signs named by their words: a clock while it waits, one tick once delivered and
 * two once read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    delivery: MessageDeliveryData;
}>();

// ----------[ Computed ]----------

const isWaiting = computed(() => props.delivery.state === "waiting");
</script>

<template>
    <span
        class="inline-flex items-center pr-1 text-text-3"
        role="img"
        :title="delivery.label"
        :aria-label="delivery.label"
        :data-chat-delivery="delivery.state"
    >
        <Icon :name="isWaiting ? 'clock' : 'tick'" :size="12" :class="delivery.isRead && 'text-brand'" />
        <template v-if="delivery.isRead">
            <Icon name="tick" :size="12" class="-ml-2 text-brand" />
        </template>
    </span>
</template>
