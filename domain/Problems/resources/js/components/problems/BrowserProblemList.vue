<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { BrowserProblem } from "@shared/browserProblems";

defineProps<{ problems: readonly BrowserProblem[] }>();
</script>

<template>
    <section v-if="problems.length" aria-label="Browser errors in this tab">
        <h3 class="m-0 text-group font-semibold uppercase tracking-wide text-text-4">Browser errors in this tab</h3>
        <ul class="divide-y divide-border" data-browser-problems>
            <template v-for="problem in problems" :key="problem.source + '\n' + problem.message">
                <li tabindex="0" class="flex items-start gap-2 py-3 focus-visible:outline-2 focus-visible:outline-focus" data-problem-row>
                    <Icon name="alert" class="shrink-0 text-danger" />
                    <div class="min-w-0 space-y-1">
                        <p class="m-0 text-small wrap-anywhere whitespace-pre-wrap text-text">{{ problem.message }}</p>
                        <code class="block text-meta break-all text-text-3">{{ problem.source }}</code>
                    </div>
                </li>
            </template>
        </ul>
    </section>
</template>
