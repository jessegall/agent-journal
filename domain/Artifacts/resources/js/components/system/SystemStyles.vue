<script setup lang="ts">
import { ref } from "vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { SystemStylesData } from "@generated/types/artifacts";
import SystemSwatch from "./SystemSwatch.vue";

/**
 * The colours of a design system, each theme beside the other, then its type in real sizes and its shape. A phone shows
 * one theme at a time.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    styles: SystemStylesData;
}>();

// ----------[ State ]----------

const shownTheme = ref(props.styles.themes[0]?.id ?? "");
</script>

<template>
    <div class="min-h-0 flex-1 overflow-auto" scroll-region data-system-styles>
        <template v-if="styles.themes.length > 1">
            <div class="px-5 pt-3 @min-[720px]:hidden">
                <SegmentedControl
                    v-model="shownTheme"
                    :label="translate('artifacts.frontend.system.theme')"
                    :items="styles.themes.map((theme) => ({ value: theme.id, label: theme.label }))"
                    fills
                />
            </div>
        </template>
        <template v-if="styles.groups.length > 0">
            <div class="grid" :class="{ '@min-[720px]:grid-cols-2': styles.themes.length > 1 }">
                <template
                    v-for="(theme, at) in styles.themes.length > 0 ? styles.themes : [null]"
                    :key="theme?.id ?? ''"
                >
                    <div
                        class="min-w-0 border-line px-5 py-8 @min-[720px]:px-9 @min-[720px]:not-first:border-l"
                        :class="{ 'hidden @min-[720px]:block': theme !== null && theme.id !== shownTheme }"
                        :style="theme === null ? undefined : { background: theme.ground, color: theme.ink }"
                        :data-system-theme="theme?.id ?? ''"
                    >
                        <template v-if="theme !== null">
                            <h2 class="m-0 text-stat font-semibold">{{ theme.label }}</h2>
                        </template>
                        <template v-for="group in styles.groups" :key="group.name">
                            <h3 class="mt-7 mb-3 text-body font-semibold">
                                {{ group.name }}
                                <span class="pl-1 font-normal opacity-60">{{ group.colours.length }}</span>
                            </h3>
                            <div class="grid grid-cols-4 gap-x-3 gap-y-4 @min-[1100px]:grid-cols-6">
                                <template v-for="colour in group.colours" :key="colour.name">
                                    <SystemSwatch
                                        :colour="colour"
                                        :value="colour.values[at] ?? ''"
                                        :ground="theme?.ground ?? '#ffffff'"
                                    />
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </template>
        <template v-if="styles.type">
            <section
                class="grid gap-10 border-t border-line px-5 py-8 @min-[900px]:grid-cols-[300px_minmax(0,1fr)] @min-[900px]:px-9"
                data-system-type
            >
                <div>
                    <h2 class="m-0 text-stat font-semibold">{{ translate("artifacts.frontend.system.type") }}</h2>
                    <template v-for="font in styles.type.fonts" :key="font.name">
                        <div class="mt-5 text-[96px] leading-none font-semibold" :style="{ fontFamily: font.stack }">
                            {{ translate("artifacts.frontend.system.specimen") }}
                        </div>
                        <p class="mt-2.5 flex items-center gap-2 text-editor font-medium">
                            {{ font.family }}
                            <template v-if="!font.hasFile">
                                <span class="rounded-badge border border-line px-1.5 text-badge text-text-3">
                                    {{ translate("artifacts.frontend.system.no_file") }}
                                </span>
                            </template>
                        </p>
                        <p class="mt-2.5 text-body leading-relaxed text-text-3" :style="{ fontFamily: font.stack }">
                            ABCDEFGHIJKLMNOPQRSTUVWXYZ
                            <br />
                            abcdefghijklmnopqrstuvwxyz
                            <br />
                            {{ translate("artifacts.frontend.system.figures") }}
                        </p>
                        <p class="mt-3 grid gap-0.5 text-editor" :style="{ fontFamily: font.stack }">
                            <template v-for="weight in styles.type.weights" :key="weight">
                                <span :style="{ fontWeight: weight }">{{ weight }}</span>
                            </template>
                        </p>
                    </template>
                </div>
                <ul>
                    <template v-for="step in styles.type.steps" :key="step.name">
                        <li
                            class="grid min-h-10 grid-cols-[minmax(0,1fr)_72px_40px_34px] items-center gap-3 border-b border-border-inner"
                        >
                            <span
                                class="truncate"
                                :class="{ 'font-mono': step.isMono }"
                                :style="{ fontSize: step.size, fontWeight: step.weight }"
                            >
                                {{ step.sample ?? step.name }}
                            </span>
                            <b class="truncate text-small font-medium">{{ step.name }}</b>
                            <i class="text-right font-mono text-meta text-text-3 not-italic">{{ step.size }}</i>
                            <i class="hidden text-right font-mono text-meta text-text-3 not-italic @min-[640px]:block">
                                {{ step.weight }}
                            </i>
                        </li>
                    </template>
                </ul>
            </section>
        </template>
        <template v-if="styles.shape">
            <section
                class="grid gap-10 border-t border-line px-5 py-8 @min-[900px]:grid-cols-[300px_minmax(0,1fr)] @min-[900px]:px-9"
                data-system-shape
            >
                <h2 class="m-0 text-stat font-semibold">{{ translate("artifacts.frontend.system.shape") }}</h2>
                <div class="grid min-w-0 gap-7">
                    <template v-if="styles.shape.corners.length > 0">
                        <div>
                            <h3 class="m-0 mb-3 text-body font-semibold">
                                {{ translate("artifacts.frontend.system.corners") }}
                            </h3>
                            <div class="grid grid-cols-5 gap-3 @min-[900px]:grid-cols-10">
                                <template v-for="corner in styles.shape.corners" :key="corner.name">
                                    <p class="m-0 min-w-0 text-small text-text-3">
                                        <i
                                            class="mb-2 block size-14 border border-border-3 bg-chip"
                                            :style="{ borderRadius: corner.value ?? undefined }"
                                        />
                                        <b class="block truncate font-medium text-text">{{ corner.name }}</b>
                                        {{ corner.value }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template v-if="styles.shape.spaces.length > 0">
                        <div>
                            <h3 class="m-0 mb-3 text-body font-semibold">
                                {{ translate("artifacts.frontend.system.spaces") }}
                            </h3>
                            <div class="flex flex-wrap items-end gap-5">
                                <template v-for="space in styles.shape.spaces" :key="space.name">
                                    <p class="m-0 text-small text-text-3">
                                        <i
                                            class="mb-2 block h-14 rounded-badge bg-text-3"
                                            :style="{ width: space.value ?? undefined }"
                                        />
                                        {{ space.value }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template v-if="styles.shape.shadows.length > 0">
                        <div>
                            <h3 class="m-0 mb-3 text-body font-semibold">
                                {{ translate("artifacts.frontend.system.shadows") }}
                            </h3>
                            <div class="flex flex-wrap gap-6">
                                <template v-for="shadow in styles.shape.shadows" :key="shadow.name">
                                    <p
                                        class="m-0 flex h-18 w-33 items-center justify-center rounded-card border border-border-2 bg-raised text-small"
                                        :style="{ boxShadow: shadow.value ?? undefined }"
                                    >
                                        {{ shadow.name }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template v-if="styles.shape.sizes.length > 0">
                        <details class="border-t border-line pt-3.5">
                            <summary class="cursor-pointer font-semibold">
                                {{ translate("artifacts.frontend.system.sizes") }}
                                <span class="font-normal text-text-3">{{ styles.shape.sizes.length }}</span>
                            </summary>
                            <ul class="mt-2">
                                <template v-for="size in styles.shape.sizes" :key="size.name">
                                    <li class="flex min-h-8 gap-3 border-t border-border-inner py-1">
                                        <span class="flex-1">{{ size.name }}</span>
                                        <span class="font-mono text-meta text-text-3">{{ size.value }}</span>
                                    </li>
                                </template>
                            </ul>
                        </details>
                    </template>
                </div>
            </section>
        </template>
    </div>
</template>
