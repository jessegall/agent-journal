<script setup lang="ts">
import SwitchCase from "@components/tabs/SwitchCase.vue";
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
        shape?: "bar" | "dot" | "progress";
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
            <SwitchCase :value="shape">
                <template #dot>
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
                <template #progress>
                    <i
                        data-step-bar
                        :data-done="bar <= step"
                        class="block h-[3px] flex-1 rounded-[2px]"
                        :class="{
                            'bg-tone-good': bar <= step,
                            'animate-pulse bg-tone-work motion-reduce:animate-none': bar === step + 1,
                            'bg-border-3': bar > step + 1,
                        }"
                    />
                </template>
                <template #bar>
                    <i
                        data-step-bar
                        :data-done="bar <= step"
                        class="block h-[3px] w-5 rounded-[2px]"
                        :class="bar <= step ? 'bg-brand' : 'bg-border-2'"
                    />
                </template>
            </SwitchCase>
        </template>
    </span>
</template>
