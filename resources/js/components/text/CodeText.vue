<script setup lang="ts">
/**
 * A text whose code blocks take the colour scheme chosen for all code; hovering a code block offers the choice. The
 * choice stands beside the text, so its words are never part of the text.
 */
import { computed, ref, useTemplateRef } from "vue";
import Select from "@components/form/Select.vue";
import { translate } from "@shared/translate";
import { COLOR_SCHEME_CHOICES, useCodeScheme } from "@shared/useCodeColors";

// ----------[ Setup ]----------

const root = useTemplateRef<HTMLElement>("root");
const hovered = ref<HTMLElement | null>(null);

// ----------[ Composables ]----------

const schemeKey = useCodeScheme(() => root.value);

// ----------[ Computed ]----------

const menuPlace = computed(() => {
    const block = hovered.value;

    return block === null ? {} : { top: `${block.offsetTop + 6}px`, right: "6px" };
});

// ----------[ Handlers ]----------

function onPointerOver(event: PointerEvent): void {
    const block = (event.target as Element | null)?.closest("pre") ?? null;

    if (block !== null && root.value?.contains(block)) hovered.value = block as HTMLElement;
}
</script>

<template>
    <div ref="root" class="group/text relative" @pointerover="onPointerOver">
        <slot />
        <template v-if="hovered !== null">
            <Select
                v-model="schemeKey"
                class="absolute w-36 opacity-0 transition-opacity group-hover/text:opacity-100 focus-within:opacity-100"
                :style="menuPlace"
                :options="COLOR_SCHEME_CHOICES"
                :aria-label="translate('core.frontend.text.code_text.code_colors')"
                narrow
                size="small"
            />
        </template>
    </div>
</template>
