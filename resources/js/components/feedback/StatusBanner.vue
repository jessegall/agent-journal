<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

defineProps<{ title: string; detail?: string; tone?: "info" | "warning" | "danger" | "success" }>();

const tones = {
    info: "text-tone-work",
    warning: "text-tone-warn",
    danger: "text-danger",
    success: "text-tone-good",
};
</script>

<template>
    <div
        role="status"
        class="flex flex-wrap items-start gap-2.5 rounded-menu border border-border-2 bg-raised px-3 py-2.5"
    >
        <Icon name="info" :size="16" class="mt-0.5 shrink-0" :class="tones[tone ?? 'info']" />
        <div class="min-w-40 flex-1 text-small text-text-2">
            <p class="text-field font-semibold text-text">{{ title }}</p>
            <template v-if="detail">
                <p>{{ detail }}</p>
            </template>
        </div>
        <template v-if="$slots.actions">
            <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
        </template>
    </div>
</template>
