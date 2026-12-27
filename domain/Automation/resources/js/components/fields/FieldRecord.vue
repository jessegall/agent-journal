<script setup lang="ts">
import type { IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import SiteIcon from "@components/icon/SiteIcon.vue";

/**
 * A line of a card with an icon, a name and a line about it, such as an integration, and its own controls at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
    line: string;
    lineTone?: "warn" | "danger";
    isWarning?: boolean;
    image?: string | null;
}>();
</script>

<template>
    <div class="flex min-h-13 items-center gap-2.5 after:w-1 pointer-coarse:min-h-15">
        <IconTile :icon="icon" class="ml-3.5 size-8!" :class="{ 'text-tone-warn': isWarning }">
            <template v-if="image" #default><SiteIcon :address="image" :size="18" /></template>
        </IconTile>
        <span class="min-w-0 flex-1 leading-4.25">
            <span class="block truncate text-body font-medium text-text pointer-coarse:text-empty">{{ title }}</span>
            <span
                class="block truncate text-small pointer-coarse:text-body"
                :class="{
                    'text-text-3': !lineTone,
                    'text-tone-warn': lineTone === 'warn',
                    'text-danger-text': lineTone === 'danger',
                }"
            >
                {{ line }}
            </span>
        </span>
        <slot />
    </div>
</template>
