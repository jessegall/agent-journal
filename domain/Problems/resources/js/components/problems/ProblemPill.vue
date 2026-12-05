<script setup lang="ts">
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import type { ProblemSummaryData } from "@generated/types/problems";

/**
 * The problems pill floating in the content's bottom-left corner, over the page and taking no room in it: the mark of
 * the most severe problem and the open count, its severities in words in its label; Fixed or All clear for four
 * seconds. A new problem is announced politely.
 */
const props = withDefaults(defineProps<{
    summary: ProblemSummaryData;
    browserErrors?: number;
    pulse: string;
    notice: string;
    ping: boolean;
}>(), { browserErrors: 0 });
const emit = defineEmits<{ open: [] }>();

const errors = computed(() => props.summary.errors + props.browserErrors);
const count = computed(() => errors.value + props.summary.warnings);

function counted(amount: number, word: string): string {
    if (amount === 0) {
        return "";
    }

    return amount === 1 ? `1 ${word}` : `${amount} ${word}s`;
}

const label = computed(() => {
    if (props.pulse) {
        return props.pulse;
    }

    const types = [counted(errors.value, "error"), counted(props.summary.warnings, "warning")];

    return `${count.value} · ${types.filter(Boolean).join(", ")}`;
});

const compact = computed(() => {
    return props.pulse ? props.pulse.split(" · ")[0] : String(count.value);
});
</script>

<template>
    <span class="sr-only" aria-live="polite">{{ notice }}</span>
    <template v-if="count || pulse">
        <div class="absolute bottom-[var(--problems-bottom,1rem)] left-4 z-10">
            <Button
                class="h-8 gap-1.5 rounded-full border border-border-2 bg-raised px-2.5 shadow-pop"
                :class="{ 'motion-safe:animate-[problem-ping_900ms_ease-out_2]': ping }"
                aria-haspopup="dialog"
                :aria-label="`${label}. Open problems`"
                :title="`${label} · Alt+Shift+I`"
                data-problem-pill
                @click="emit('open')"
            >
                <template v-if="pulse">
                    <Icon name="tick" />
                </template>
                <template v-else>
                    <Icon
                        :name="errors ? 'alert' : 'warn'"
                        :class="errors ? 'text-danger' : 'text-warning'"
                    />
                </template>
                <span class="tabular-nums">{{ compact }}</span>
            </Button>
        </div>
    </template>
</template>
