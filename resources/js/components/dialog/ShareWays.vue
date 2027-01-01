<script setup lang="ts">
import DialogWay from "@components/dialog/DialogWay.vue";
import type { ShownIconName } from "@components/icon/Icon.vue";

/**
 * The two ways to share something, each as a choice with a line on what it gives.
 */

// ----------[ Types ]----------

export type ShareWay = { key: string; icon: ShownIconName; label: string; line: string };

// ----------[ Setup ]----------

defineProps<{
    ways: ShareWay[];
}>();

const emit = defineEmits<{
    choose: [key: string];
}>();
</script>

<template>
    <div class="grid gap-3 p-4" data-share-ways>
        <template v-for="way in ways" :key="way.key">
            <DialogWay
                :icon="way.icon"
                :label="way.label"
                :line="way.line"
                v-bind="{ [`data-share-${way.key}`]: '' }"
                @click="emit('choose', way.key)"
            />
        </template>
    </div>
</template>
