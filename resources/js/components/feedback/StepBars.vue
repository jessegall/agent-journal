<script setup lang="ts">
import { translate } from "@shared/translate";

/**
 * Where a guided flow stands, named Step 2 of 3 for a screen reader. As bars (a guided dialog's header), the brand
 * colour runs up to the step shown; as dots (a setup's bar), the steps done are grey, the step shown is a long dark dot
 * and the steps ahead are light.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        count: number;
        step: number;
        shape?: "bar" | "dot";
    }>(),
    {
        shape: "bar",
    },
);
</script>

<template>
    <span
        class="flex items-center"
        :class="shape === 'dot' ? 'gap-1.5' : 'gap-1'"
        role="img"
        :aria-label="translate('core.frontend.feedback.step_bars.step_of', { step, count })"
    >
        <template v-for="bar in count" :key="bar">
            <template v-if="shape === 'dot'">
                <i
                    data-step-bar
                    :data-done="bar <= step"
                    class="block h-1.5 rounded-full"
                    :class="{
                        'w-[18px] rounded-[3px] bg-text': bar === step,
                        'w-1.5 bg-text-3': bar < step,
                        'w-1.5 bg-border-3': bar > step,
                    }"
                />
            </template>
            <template v-else>
                <i
                    data-step-bar
                    :data-done="bar <= step"
                    class="block h-[3px] w-5 rounded-[2px]"
                    :class="bar <= step ? 'bg-brand' : 'bg-border-2'"
                />
            </template>
        </template>
    </span>
</template>
