<script setup lang="ts">
import type { ZipLineData } from "@generated/types/artifacts";

/**
 * The lines of what a zip holds, each with a mark that says how it stands.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    tone: "good" | "wrong" | "left";
    lines: ZipLineData[];
}>();

const MARKS = { good: "✓", wrong: "✕", left: "!" };
</script>

<template>
    <template v-if="lines.length > 0">
        <section class="flex flex-col gap-2" :data-zip-lines="tone">
            <h2 class="flex items-baseline gap-2 text-group font-semibold text-text-3 uppercase">
                {{ title }}
                <span class="tabular-nums">{{ lines.length }}</span>
            </h2>
            <ul class="flex flex-col rounded-card border border-border-1">
                <template v-for="(line, at) in lines" :key="at">
                    <li class="flex items-start gap-3 border-border-inner px-3.5 py-2.5 not-first:border-t">
                        <span
                            class="mt-px w-3 shrink-0 text-center font-semibold"
                            :class="{
                                'text-tone-good': tone === 'good',
                                'text-danger': tone === 'wrong',
                                'text-tone-warn': tone === 'left',
                            }"
                            aria-hidden="true"
                        >
                            {{ MARKS[tone] }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block">{{ line.title }}</span>
                            <span class="block text-small break-words text-text-3">{{ line.detail }}</span>
                        </span>
                        <template v-if="line.note">
                            <span class="shrink-0 text-small text-text-3">{{ line.note }}</span>
                        </template>
                    </li>
                </template>
            </ul>
        </section>
    </template>
</template>
