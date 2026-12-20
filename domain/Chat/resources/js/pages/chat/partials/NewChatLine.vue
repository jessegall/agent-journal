<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * The one line under the field of a new chat: what stands in the way of sending, with the way out beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    action?: string;
    isRefusal?: boolean;
}>();

const emit = defineEmits<{
    act: [];
}>();
</script>

<template>
    <div
        class="flex items-center gap-3 px-1 text-field"
        :class="isRefusal ? 'text-danger' : 'text-text-2'"
        :role="isRefusal ? 'alert' : 'status'"
        data-new-chat-line
    >
        <span>{{ text }}</span>
        <template v-if="action">
            <SecondaryButton size="small" @click="emit('act')">{{ action }}</SecondaryButton>
        </template>
    </div>
</template>
