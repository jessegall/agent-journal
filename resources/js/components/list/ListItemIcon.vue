<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconStatusMark from "@components/icon/IconStatusMark.vue";
import type { IconStatus } from "@components/icon/iconStatus";

/**
 * The icon a list row leads with, in its square tile, with the row's state as a small round mark on its corner,
 * named for a screen reader.
 */

// ----------[ Setup ]----------

defineProps<{
    name: IconName;
    mark?: IconStatus | null;
    markLabel?: string;
    tone?: "danger";
}>();
</script>

<template>
    <span
        class="relative grid size-8 shrink-0 place-items-center rounded-field border"
        :class="tone === 'danger' ? 'border-danger-line bg-danger-soft text-danger' : 'border-line bg-chip text-text-2'"
    >
        <Icon :name="name" :size="16" />
        <template v-if="mark">
            <IconStatusMark :status="mark" :label="markLabel" data-row-mark />
        </template>
    </span>
</template>
