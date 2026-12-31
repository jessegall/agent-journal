<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ExtensionRunData } from "@/generated/types/core";

/**
 * An install or removal under way, with its steps and Stop, or one that failed, with why and what is back.
 */

// ----------[ Setup ]----------

defineProps<{
    run: ExtensionRunData;
    copyLabel: string;
}>();
</script>

<template>
    <div class="flex flex-col" data-extension-run>
        <div class="flex items-center gap-3 border-b border-line pb-2">
            <h3 class="m-0 min-w-0 flex-1 text-body font-semibold text-text">{{ run.title }}</h3>
            <template v-if="run.time">
                <span class="text-field text-text-3 tabular-nums">{{ run.time }}</span>
            </template>
        </div>
        <ul class="m-0 list-none border-b border-line px-0 py-2" aria-live="polite">
            <template v-for="step in run.steps" :key="step.name">
                <li
                    class="-ml-7 flex items-start gap-3 py-2 text-empty"
                    :class="{
                        'text-text-4': step.state === 'waiting',
                        'text-text-2': step.state === 'done',
                        'font-medium text-text': step.state === 'now' || step.state === 'failed',
                    }"
                    :data-state="step.state"
                >
                    <span class="flex h-5 w-4 flex-none items-center justify-center">
                        <SwitchCase :value="step.state">
                            <template #done><Icon name="tick" :size="14" class="text-good" /></template>
                            <template #now><Spinner size="md" /></template>
                            <template #failed><Icon name="close" :size="14" class="text-danger" /></template>
                            <template #default><span class="size-2.5 rounded-full border border-border-3" /></template>
                        </SwitchCase>
                    </span>
                    <span class="min-w-0 flex-1">
                        {{ step.name }}
                        <template v-if="step.note">
                            <span class="block text-field font-normal text-text-2">{{ step.note }}</span>
                        </template>
                    </span>
                    <template v-if="step.took">
                        <span class="text-field font-normal text-text-3 tabular-nums">{{ step.took }}</span>
                    </template>
                </li>
            </template>
        </ul>
        <div class="mt-7 flex flex-wrap items-center gap-2">
            <template v-if="run.stop"><PageActionButton :action="run.stop" size="large" /></template>
            <template v-if="run.retry"><PageActionButton :action="run.retry" size="large" is-primary /></template>
            <template v-if="run.report"><CopyButton :text="run.report" :copy-label="copyLabel" /></template>
            <p class="m-0 ml-2 min-w-0 text-body text-text-2">{{ run.line }} {{ run.footText }}</p>
        </div>
    </div>
</template>
