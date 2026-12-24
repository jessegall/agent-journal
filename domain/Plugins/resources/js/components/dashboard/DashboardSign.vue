<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import type { DashboardTone } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * The small sign beside a value that is good, asks for care or is wrong; nothing for a neutral one.
 */

// ----------[ Setup ]----------

defineProps<{
    tone: DashboardTone | null;
}>();

const SIGNS: Record<Exclude<DashboardTone, "neutral">, { icon: IconName; color: string }> = {
    good: { icon: "tick", color: "text-tone-good" },
    warn: { icon: "warn", color: "text-tone-warn" },
    danger: { icon: "alert", color: "text-danger-text" },
};
</script>

<template>
    <template v-if="tone !== null && tone !== 'neutral'">
        <span
            role="img"
            class="flex flex-none"
            :class="SIGNS[tone].color"
            :aria-label="translate(`plugins.frontend.dashboard.tone.${tone}`)"
            :data-dashboard-sign="tone"
        >
            <Icon :name="SIGNS[tone].icon" :size="14" />
        </span>
    </template>
</template>
