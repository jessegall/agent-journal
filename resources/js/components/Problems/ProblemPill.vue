<script setup lang="ts">
import { computed } from 'vue';
import Button from '@/components/kit/Button.vue';
import Icon from '@/components/kit/Icon.vue';
import Spinner from '@/components/kit/Spinner.vue';
import type { ProblemSummaryData } from '@/types/generated';

/**
 * The Problems pill in the content's bottom-left corner, over the page and taking no room in it: the open count and
 * its severities in words, its mark the most severe; Fixing while a repair waits, Fixed or All clear for four
 * seconds; below 760 px the count alone, above the composer. A new problem is announced politely.
 */
const props = defineProps<{ summary: ProblemSummaryData; pulse: string; notice: string; ping: boolean }>();
const emit = defineEmits<{ open: [] }>();

const count = computed(() => props.summary.errors + props.summary.warnings);

function counted(amount: number, word: string): string {
    return amount === 0 ? '' : `${amount} ${word}${amount === 1 ? '' : 's'}`;
}

const label = computed(() => {
    if (props.summary.fixingLabel) {
        return props.summary.fixingLabel;
    }

    if (props.pulse) {
        return props.pulse;
    }

    const kinds = [counted(props.summary.errors, 'error'), counted(props.summary.warnings, 'warning')];

    return `${count.value} · ${kinds.filter(Boolean).join(', ')}`;
});

const compact = computed(() => {
    if (props.summary.fixingLabel) {
        return 'Fixing…';
    }

    return props.pulse ? props.pulse.split(' · ')[0] : String(count.value);
});
</script>

<template>
    <span class="sr-only" aria-live="polite">{{ notice }}</span>
    <Button
        v-if="count || summary.fixing || pulse"
        class="absolute bottom-[var(--problems-bottom,1rem)] left-4 z-10 h-8 gap-2 whitespace-nowrap rounded-full border border-border-2 bg-raised shadow-pop"
        :class="{ 'motion-safe:animate-[problem-ping_900ms_ease-out_2]': ping }"
        aria-haspopup="dialog"
        :aria-label="`${label}. Open Problems`"
        title="Problems · Alt+Shift+I"
        data-problem-pill
        @click="emit('open')"
    >
        <Spinner v-if="summary.fixing" />
        <Icon v-else-if="pulse" name="tick" />
        <Icon v-else :name="summary.errors ? 'alert' : 'warn'" :class="summary.errors ? 'text-danger' : 'text-warning'" />
        <span class="hidden min-[760px]:inline">{{ label }}</span>
        <span class="min-[760px]:hidden">{{ compact }}</span>
    </Button>
</template>
