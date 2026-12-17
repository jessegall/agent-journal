<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconStatusMark from "@components/icon/IconStatusMark.vue";
import type { IconStatus } from "@components/icon/iconStatus";

/**
 * The icon a list row or a card leads with, in its square tile, with the state as a small round mark on its corner,
 * named for a screen reader; small on a card's line.
 */

// ----------[ Setup ]----------

defineProps<{
    name: IconName;
    mark?: IconStatus | null;
    markLabel?: string;
    tone?: "danger";
    size?: "sm";
}>();
</script>

<template>
    <span
        class="relative grid shrink-0 place-items-center"
        :class="[
            tone === 'danger' ? 'border-danger-line bg-danger-soft text-danger' : 'border-line bg-chip text-text-2',
            size === 'sm' ? 'size-[22px] rounded-md' : 'size-8 rounded-field border',
        ]"
    >
        <Icon :name="name" :size="size === 'sm' ? 13 : 16" />
        <template v-if="mark">
            <IconStatusMark :status="mark" :label="markLabel" data-row-mark />
        </template>
    </span>
</template>
