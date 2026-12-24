<script setup lang="ts">
import { computed } from "vue";
import { heightOf, linePath, pathAbove, type LineValues } from "@shared/valueLine";

/**
 * How a value went, as a line in the box it is given, with its limit as a dashed line, what lies above the threshold in
 * the colour of its tone, and a dot at its end. A second line, such as a share of the first, runs quietly below it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    values: LineValues;
    label: string;
    top: number;
    limit: number;
    threshold: number;
    tone?: "danger" | "warn";
    secondValues?: LineValues;
    strong?: boolean;
}>();

const TONES = {
    danger: { line: "stroke-danger", dot: "bg-danger" },
    warn: { line: "stroke-tone-warn", dot: "bg-tone-warn" },
    none: { line: "", dot: "bg-text-3" },
};

// ----------[ Computed ]----------

const look = computed(() => TONES[props.tone ?? "none"]);
const limitHeight = computed(() => heightOf(props.limit, props.top).toFixed(2));
const last = computed(() => props.values.at(-1) ?? null);
</script>

<template>
    <span class="relative block" data-value-line>
        <svg
            class="absolute inset-0 size-full overflow-visible [&_path]:[vector-effect:non-scaling-stroke]"
            viewBox="0 0 100 100"
            preserveAspectRatio="none"
            fill="none"
            stroke-linecap="round"
            stroke-linejoin="round"
            role="img"
            :aria-label="label"
        >
            <path
                :d="`M0 ${limitHeight}L100 ${limitHeight}`"
                :class="strong ? 'stroke-text-3' : 'stroke-border-3'"
                :stroke-width="strong ? 1.5 : 1"
                :stroke-dasharray="strong ? '6 4' : '4 3'"
            />
            <template v-if="secondValues && secondValues.length > 0">
                <path :d="linePath(secondValues, top)" class="stroke-border-3" stroke-width="2" />
            </template>
            <path
                :d="linePath(values, top)"
                :class="strong ? 'stroke-text-3' : 'stroke-text-4'"
                :stroke-width="strong ? 2 : 1.5"
            />
            <template v-if="tone">
                <path
                    :d="pathAbove(values, top, threshold)"
                    :class="look.line"
                    stroke-width="2"
                    data-value-line-above
                />
            </template>
        </svg>
        <template v-if="last !== null">
            <i
                class="absolute left-full size-1.5 -translate-1/2 rounded-full"
                :class="look.dot"
                :style="{ top: `${heightOf(last, top)}%` }"
            />
        </template>
    </span>
</template>
