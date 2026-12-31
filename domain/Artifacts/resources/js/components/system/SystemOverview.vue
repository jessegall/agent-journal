<script setup lang="ts">
import { computed } from "vue";
import type { SystemOverviewData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import SystemDrawingCard from "./SystemDrawingCard.vue";

/**
 * How a design system looks: its two themes side by side with a few drawings and its colours, then its type, shape and
 * where it is used. A system without components fills the opening with its colours.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    overview: SystemOverviewData;
}>();

// ----------[ Computed ]----------

const typography = computed(() => props.overview.type);
const shape = computed(() => props.overview.shape);
</script>

<template>
    <div class="min-h-0 flex-1 overflow-auto" scroll-region data-system-overview>
        <template v-if="props.overview.tiles.length === 0 && props.overview.samples.length === 0">
            <div class="border-b border-line">
                <div class="grid" :class="{ '@min-[720px]:grid-cols-2': overview.looks.length > 1 }">
                    <template v-for="look in overview.looks" :key="look.id">
                        <div
                            class="flex min-w-0 flex-col border-line px-5 pt-7 not-first:border-t @min-[720px]:px-9 @min-[720px]:pt-11 @min-[720px]:not-first:border-t-0 @min-[720px]:not-first:border-l"
                            :style="{ background: look.ground, color: look.ink }"
                            :data-system-look="look.id"
                        >
                            <span
                                class="text-[60px] leading-none font-semibold tracking-tight break-words @min-[720px]:text-[92px]"
                            >
                                {{ overview.name }}
                            </span>
                            <template v-if="overview.tagline">
                                <span class="mt-2.5 text-card opacity-70">{{ overview.tagline }}</span>
                            </template>
                            <div class="mt-6 mb-7 grid grid-cols-1 gap-4 @min-[1100px]:grid-cols-2">
                                <template v-for="card in look.drawings" :key="card.name">
                                    <SystemDrawingCard :card="card" theme="" />
                                </template>
                            </div>
                            <template v-if="look.strip.length > 0">
                                <div class="-mx-5 mt-auto flex h-13 border-t border-line @min-[720px]:-mx-9">
                                    <template v-for="(colour, at) in look.strip" :key="at">
                                        <i class="flex-1" :style="{ background: colour }" />
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <template v-else>
            <div class="grid border-b border-line @min-[720px]:grid-cols-2" data-system-mosaic>
                <div
                    class="flex min-h-105 flex-col px-5 py-7 @min-[720px]:px-9 @min-[720px]:py-11"
                    :style="{ background: overview.looks[0].ground, color: overview.looks[0].ink }"
                >
                    <span
                        class="text-[60px] leading-none font-semibold tracking-tight break-words @min-[720px]:text-[92px]"
                    >
                        {{ overview.name }}
                    </span>
                    <template v-if="overview.tagline">
                        <span class="mt-3 text-[17px] opacity-80">{{ overview.tagline }}</span>
                    </template>
                    <div class="mt-auto grid gap-3 pt-8">
                        <template v-for="sample in overview.samples" :key="sample.name">
                            <p
                                class="m-0 rounded-field px-4 py-3 text-[17px] font-medium"
                                :style="{ background: sample.ground, color: sample.ink }"
                            >
                                {{ sample.name }}
                            </p>
                        </template>
                    </div>
                </div>
                <div class="grid min-h-95 auto-rows-fr grid-cols-2 @min-[900px]:grid-cols-3">
                    <template v-for="tile in overview.tiles" :key="tile.name">
                        <p
                            class="m-0 flex flex-col justify-end p-3.5 text-body font-medium"
                            :style="{ background: tile.ground, color: tile.ink }"
                        >
                            {{ tile.name }}
                            <i class="font-mono text-meta font-normal not-italic">{{ tile.ground }}</i>
                        </p>
                    </template>
                </div>
            </div>
        </template>
        <div class="grid grid-cols-1 @min-[900px]:grid-cols-[minmax(0,1fr)_292px_308px]">
            <template v-if="overview.contents.length > 0">
                <section class="px-5 py-5 @min-[900px]:px-9" data-system-contents>
                    <h2 class="m-0 text-body font-semibold">{{ translate("artifacts.frontend.system.in_it") }}</h2>
                    <ul class="mt-2">
                        <template v-for="fact in overview.contents" :key="fact.label">
                            <li class="flex min-h-8 items-center gap-3">
                                <span class="flex-1" :class="{ 'text-text-3': !fact.isGood }">{{ fact.label }}</span>
                                <span class="text-text-3">{{ fact.value }}</span>
                            </li>
                        </template>
                    </ul>
                </section>
            </template>
            <template v-if="typography">
                <section class="px-5 py-5 @min-[900px]:px-9" data-system-type>
                    <h2 class="m-0 text-body font-semibold">{{ translate("artifacts.frontend.system.type") }}</h2>
                    <div class="mt-2 grid grid-cols-1 items-end gap-4 @min-[640px]:grid-cols-[210px_1fr]">
                        <div>
                            <template v-for="font in typography.fonts" :key="font.name">
                                <div
                                    class="truncate text-[46px] leading-tight font-semibold tracking-tight"
                                    :class="{ 'text-title font-normal': font.name !== typography.fonts[0].name }"
                                    :style="{ fontFamily: font.stack }"
                                >
                                    {{ font.family }}
                                </div>
                            </template>
                        </div>
                        <ul class="grid gap-px">
                            <template v-for="step in typography.steps" :key="step.name">
                                <li
                                    class="flex items-baseline justify-between gap-3 leading-snug"
                                    :style="{ fontSize: step.size, fontWeight: step.weight }"
                                >
                                    <span class="truncate">{{ step.name }}</span>
                                    <i class="font-mono text-meta font-normal text-text-3 not-italic">
                                        {{ step.size }}
                                    </i>
                                </li>
                            </template>
                        </ul>
                    </div>
                </section>
            </template>
            <template v-if="shape">
                <section class="px-5 py-5 @min-[900px]:px-9" data-system-shape>
                    <h2 class="m-0 text-body font-semibold">{{ translate("artifacts.frontend.system.shape") }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <template v-for="corner in shape.corners.slice(0, 5)" :key="corner.name">
                            <i
                                :title="corner.name"
                                class="size-11 border border-border-3 bg-chip"
                                :style="{ borderRadius: corner.value ?? undefined }"
                            />
                        </template>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-4">
                        <template v-for="shadow in shape.shadows.slice(0, 3)" :key="shadow.name">
                            <i
                                :title="shadow.name"
                                class="h-10 w-18 rounded-field border border-border-2 bg-raised"
                                :style="{ boxShadow: shadow.value ?? undefined }"
                            />
                        </template>
                    </div>
                </section>
            </template>
            <section class="px-5 py-5 @min-[900px]:px-9" data-system-uses>
                <h2 class="m-0 text-body font-semibold">{{ translate("artifacts.frontend.system.in_use") }}</h2>
                <ul class="mt-2">
                    <template v-for="use in overview.uses" :key="use.label">
                        <li class="flex min-h-8 items-center gap-3">
                            <span class="min-w-0 flex-1 truncate">{{ use.label }}</span>
                            <span :class="use.isGood ? 'text-tone-good' : 'text-text-3'">{{ use.value }}</span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</template>
