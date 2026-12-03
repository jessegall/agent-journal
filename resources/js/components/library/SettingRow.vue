<script setup lang="ts">
import { useId } from "vue";

/**
 * One setting in a SettingGroup: a title with its hint on one side and its control from the slot on the other, or below
 * it in a block row. The slot receives titleId and hintId, so a control can name itself with them.
 */
withDefaults(defineProps<{ title: string; hint?: string; compact?: boolean; start?: boolean; width?: 'short' | 'medium' | 'long'; block?: boolean }>(), {
    hint: undefined,
    block: false,
});

const titleId = useId();
const hintId = useId();
</script>

<template>
    <div
        :class="[compact ? 'gap-3' : 'gap-4 border-b border-line px-3.5 py-3 last:border-b-0', block ? 'flex flex-col items-stretch' : start ? 'flex items-start' : 'flex items-center', { 'justify-between': !compact && !block }]"
    >
        <div :class="compact ? { short: 'w-12 shrink-0', medium: 'w-16 shrink-0', long: 'w-24 shrink-0' }[width ?? 'medium'] : 'min-w-0'">
            <p :id="titleId" :class="compact ? 'text-small text-text-3' : 'text-body text-text'">{{ title }}</p>
            <template v-if="hint">
                <p :id="hintId" class="text-small text-text-3">{{ hint }}</p>
            </template>
        </div>
        <div :class="block ? '' : compact ? 'min-w-0 flex-1' : 'flex shrink-0 items-center justify-end text-right'">
            <slot :title-id="titleId" :hint-id="hint ? hintId : undefined" />
        </div>
    </div>
</template>
