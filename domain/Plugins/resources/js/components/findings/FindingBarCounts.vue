<script setup lang="ts">
import { numberText, shareText } from "../../composables/findingNumbers";

/**
 * The numbers behind the bar of a rule or folder: how many findings it has, which part of them, and how many are new and
 * gone. A column without a number keeps its width.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
    total: number | undefined;
    hasNew: boolean;
    hasGone: boolean;
    added?: number;
    gone?: number | null;
}>();
</script>

<template>
    <span class="w-11 flex-none text-right text-body font-medium text-text tabular-nums">{{ numberText(count) }}</span>
    <template v-if="total !== undefined">
        <span class="w-11 flex-none text-right text-small text-text-3 tabular-nums">{{ shareText(count, total) }}</span>
    </template>
    <template v-if="hasNew">
        <span class="w-11 flex-none text-right text-small text-tone-warn tabular-nums max-sm:hidden">
            {{ added ? `+${numberText(added)}` : "" }}
        </span>
    </template>
    <template v-if="hasGone">
        <span class="w-11 flex-none text-right text-small text-tone-good tabular-nums max-sm:hidden">
            {{ gone ? `−${numberText(gone)}` : "" }}
        </span>
    </template>
</template>
