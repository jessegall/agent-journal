<script setup lang="ts">
import type { HomePage, RecordPanelData, Tone } from "@/generated/types/core";
import { useSidePanels } from "@shared/sidePanels";
import TextLink from "@components/Text/TextLink.vue";
import { Link } from "@inertiajs/vue3";

/**
 * Home: a short briefing of what needs the owner and how the week went, every word from the server.
 */
defineProps<HomePage>();

const panels = useSidePanels();

function openPanel(panel: RecordPanelData): void {
    panels.open(panel.recordType, panel.recordKey, panel.label);
}

const numberTones: Record<Tone, string> = {
    neutral: "text-text-3",
    good: "text-tone-good",
    warn: "text-tone-warn",
    danger: "text-danger",
    note: "text-text-2",
    muted: "text-text-4",
};
</script>

<template>
    <div class="mx-auto flex w-full max-w-[620px] flex-col gap-10 px-6 py-10" data-home>
        <header class="flex flex-col gap-2">
            <div class="flex items-center justify-between gap-4">
                <span class="text-caption text-text-3">{{ date }}</span>
                <template v-if="unread">
                    <Link
                        :href="unread.href"
                        class="inline-flex h-[26px] items-center gap-2 rounded-full bg-chip px-3 text-caption text-text-2 hover:text-text"
                        data-home-unread
                    >
                        <span class="size-1.5 rounded-full bg-status-waiting" aria-hidden="true" />{{ unread.label }}
                    </Link>
                </template>
            </div>
            <h1 class="text-[30px] leading-tight font-medium text-text">{{ headline }}</h1>
        </header>

        <template v-if="needs.length > 0">
            <section class="flex flex-col gap-3" data-home-needs>
                <h2 class="text-caption text-text-3">{{ needsLabel }}</h2>
                <ol class="flex flex-col">
                    <template v-for="(need, index) in needs" :key="need.href + need.label">
                        <li class="flex items-baseline gap-4 border-t border-line py-3 first:border-t-0" data-home-need>
                            <span class="w-6 shrink-0 text-[22px] font-light" :class="numberTones[need.tone]">{{
                                index + 1
                            }}</span>
                            <div class="flex min-w-0 grow flex-col gap-0.5">
                                <p class="text-[15px] text-text">{{ need.label }}</p>
                                <p class="truncate text-caption text-text-3">{{ need.line }}</p>
                            </div>
                            <template v-if="need.panel">
                                <TextLink @click="openPanel(need.panel)">{{ need.actionLabel }}</TextLink>
                            </template>
                            <template v-else>
                                <TextLink :href="need.href">{{ need.actionLabel }}</TextLink>
                            </template>
                        </li>
                    </template>
                </ol>
            </section>
        </template>

        <template v-if="figures.length > 0">
            <section class="flex flex-col gap-3" data-home-week>
                <h2 class="text-caption text-text-3">{{ weekLabel }}</h2>
                <dl class="grid grid-cols-2 sm:grid-cols-4">
                    <template v-for="figure in figures" :key="figure.label">
                        <div
                            class="flex flex-col-reverse gap-1 border-l border-line px-4 first:border-l-0 first:pl-0"
                            data-home-figure
                        >
                            <dt class="text-caption text-text-3">{{ figure.label }}</dt>
                            <dd class="text-[26px] font-medium text-text">{{ figure.value }}</dd>
                        </div>
                    </template>
                </dl>
            </section>
        </template>
    </div>
</template>
