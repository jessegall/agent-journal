<script setup lang="ts">
import { ref } from "vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { SystemStylesData } from "@generated/types/artifacts";
import SystemStylesType from "./SystemStylesType.vue";
import SystemStylesShape from "./SystemStylesShape.vue";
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
            <SystemStylesType :type="styles.type" />
        </template>
        <template v-if="styles.shape">
            <SystemStylesShape :shape="styles.shape" />
        </template>
    </div>
</template>
