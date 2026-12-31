<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The fonts of a design system with a specimen of each, and its steps of text in real sizes.
 */

// ----------[ Setup ]----------

defineProps<{
    type: NonNullable<SystemStylesData["type"]>;
}>();
</script>

<template>
    <section
        class="grid gap-10 border-t border-line px-5 py-8 @min-[900px]:grid-cols-[300px_minmax(0,1fr)] @min-[900px]:px-9"
        data-system-type
    >
        <div>
            <h2 class="m-0 text-stat font-semibold">{{ translate("artifacts.frontend.system.type") }}</h2>
            <template v-for="font in type.fonts" :key="font.name">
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
                    <template v-for="weight in type.weights" :key="weight">
                        <span :style="{ fontWeight: weight }">{{ weight }}</span>
                    </template>
                </p>
            </template>
        </div>
        <ul>
            <template v-for="step in type.steps" :key="step.name">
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
