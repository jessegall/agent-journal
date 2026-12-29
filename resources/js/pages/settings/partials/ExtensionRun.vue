<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import type { ExtensionRunData } from "@/generated/types/core";

/**
 * An install under way, with its six steps and Stop, or one that failed, with why and what is back.
 */

// ----------[ Setup ]----------

defineProps<{
    run: ExtensionRunData;
    closeHref: string;
    copyLabel: string;
}>();
</script>

<template>
    <div class="flex max-w-140 flex-col" data-extension-run>
        <h3 class="m-0 text-empty font-semibold text-text">{{ run.title }}</h3>
        <p class="mt-1 mb-5 text-field text-text-3" aria-live="polite">{{ run.line }}</p>
        <template v-if="!run.isFailed">
            <div class="mb-5 h-0.75 overflow-hidden rounded-full bg-bar-track" role="progressbar">
                <div
                    class="h-full origin-left bg-brand transition-transform duration-500 motion-reduce:transition-none"
                    :style="{ transform: `scaleX(${run.progress})` }"
                />
            </div>
        </template>
        <ul class="m-0 list-none p-0">
            <template v-for="step in run.steps" :key="step.name">
                <li
                    class="flex items-start gap-3 py-2 text-empty"
                    :class="{
                        'text-text-4': step.state === 'waiting',
                        'text-text-2': step.state === 'done',
                        'font-medium text-text': step.state === 'now' || step.state === 'failed',
                    }"
                    :data-state="step.state"
                >
                    <span class="flex h-5 w-4 flex-none items-center justify-center">
                        <template v-if="step.state === 'done'">
                            <Icon name="tick" :size="14" class="text-good" />
                        </template>
                        <template v-else-if="step.state === 'now'"><Spinner size="md" /></template>
                        <template v-else-if="step.state === 'failed'">
                            <Icon name="close" :size="14" class="text-danger" />
                        </template>
                        <template v-else><span class="size-2.5 rounded-full border border-border-3" /></template>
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
        <template v-if="run.report">
            <pre
                class="mt-3 mb-0 rounded-field border border-line bg-code-bg px-3.5 py-3 font-mono text-small whitespace-pre-wrap text-text-2"
                >{{ run.report }}</pre
            >
        </template>
        <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-line pt-3">
            <p class="m-0 min-w-0 flex-1 text-field text-text-2">{{ run.footText }}</p>
            <template v-if="run.isFailed">
                <Link :href="closeHref" class="flex h-9 items-center px-3 text-body text-text-2 hover:text-text">
                    {{ run.closeLabel }}
                </Link>
            </template>
            <template v-if="run.stop"><PageActionButton :action="run.stop" /></template>
            <template v-if="run.retry"><PageActionButton :action="run.retry" /></template>
            <template v-if="run.report"><CopyButton :text="run.report" :copy-label="copyLabel" /></template>
        </div>
    </div>
</template>
