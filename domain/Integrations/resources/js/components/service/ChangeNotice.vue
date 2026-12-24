<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { useHostedActions } from "@shared/usePageActions";
import type { ChangeNoticeData } from "@generated/types/integrations";

/**
 * Above a change that can no longer be approved: who changed what since, with the button to the newer one, or when.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ChangeNoticeData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <div
        role="alert"
        class="flex items-center gap-2.5 rounded-card border bg-bg-2 text-body"
        :class="notice.next ? 'border-border-2 py-2 pr-2.5 pl-3.5' : 'border-tone-warn/40 px-4 py-3'"
        data-change-notice
    >
        <span class="flex flex-none text-tone-warn"><Icon name="help" :size="16" /></span>
        <span class="min-w-0 flex-1 font-medium text-text">{{ notice.text }}</span>
        <template v-if="notice.next">
            <SecondaryButton size="small" data-change-show-new @click="choose(notice.next)">
                {{ notice.next.label }}
            </SecondaryButton>
        </template>
        <template v-if="notice.time">
            <span class="text-small text-text-3 tabular-nums">{{ clockTime(notice.time) }}</span>
        </template>
    </div>
</template>
