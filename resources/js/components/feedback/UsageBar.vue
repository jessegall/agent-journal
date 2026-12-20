<script setup lang="ts">
import { computed } from "vue";
import { resetWords } from "@shared/usageTime";
import { useNow } from "@shared/useNow";
import { translate } from "@shared/translate";

/**
 * How much of something is used: its name, when it starts again, the percent and a bar, yellow from 75 percent and red once
 * all of it is used.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        percent: number;
        resetsAt?: string;
        small?: boolean;
    }>(),
    {
        resetsAt: undefined,
        small: false,
    },
);

const WARNING_PERCENT = 75;

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const isFull = computed(() => props.percent >= 100);
const isHigh = computed(() => props.percent >= WARNING_PERCENT && !isFull.value);

const detail = computed(() => {
    if (props.resetsAt === undefined) return "";

    const reset = resetWords(props.resetsAt, now.value);

    return isFull.value ? translate("core.frontend.usage.limit_reached", { reset }) : reset;
});

const barColour = computed(() => {
    if (isFull.value) return "bg-danger-fill";

    return isHigh.value ? "bg-tone-warn" : "bg-text-3";
});
</script>

<template>
    <div class="grid min-w-0 text-text" :class="small ? 'gap-1 text-small' : 'gap-1.5 text-body'" data-usage-bar>
        <div class="flex min-w-0 items-baseline gap-2 whitespace-nowrap">
            <span>{{ label }}</span>
            <span class="min-w-0 flex-1 truncate text-small" :class="isFull ? 'text-danger' : 'text-text-3'">
                {{ detail }}
            </span>
            <b
                class="font-medium tabular-nums"
                :class="{ 'text-danger': isFull, 'text-tone-warn': isHigh }"
                data-usage-percent
            >
                {{ percent }}%
            </b>
        </div>
        <div
            class="overflow-hidden rounded-full bg-bar-track"
            :class="small ? 'h-1' : 'h-1.5'"
            role="meter"
            :aria-label="label"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <div
                class="h-full rounded-full transition-[width] duration-200 motion-reduce:transition-none"
                :class="barColour"
                :style="{ width: `${percent}%` }"
            />
        </div>
    </div>
</template>
