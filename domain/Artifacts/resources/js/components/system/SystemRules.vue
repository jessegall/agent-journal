<script setup lang="ts">
import type { RuleLineData } from "@generated/types/artifacts";

/**
 * The rules of a design system as plain lines, with what was added and removed.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: RuleLineData[];
}>();
</script>

<template>
    <div class="flex max-w-170 flex-col gap-1.5 text-body text-text-2">
        <p
            v-for="(line, at) in lines"
            :key="at"
            class="m-0 break-words"
            :class="{
                'pt-2 font-medium text-text': line.type === 'heading',
                'rounded-control bg-danger-soft px-1 line-through': line.change === 'removed',
                'rounded-control bg-hover px-1 font-medium text-text': line.change === 'added',
            }"
            :data-rule-change="line.change || null"
        >
            {{ line.text }}
        </p>
    </div>
</template>
