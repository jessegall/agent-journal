<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";

/**
 * The flush icon button with its tooltip: a 24 px square in a quiet grey, filled slightly on hover, its tip shown on
 * hover or focus after a short delay, on the page's top layer. The label names the whole action for a screen reader, and every other attribute
 * belongs to the button.
 */
defineOptions({ inheritAttrs: false });

withDefaults(
    defineProps<{
        icon: IconName;
        tip: string;
        label: string;
        isPressed?: boolean;
        iconSize?: number;
        tipSide?: "top" | "left";
        expanded?: boolean;
        controls?: string;
    }>(),
    {
        isPressed: undefined,
        iconSize: 16,
        tipSide: "top",
        expanded: undefined,
        controls: undefined,
    },
);

const box = ref<HTMLElement | null>(null);

/**
 * Moves focus to the button itself, as a closed panel returns it there.
 */
function focus(): void {
    box.value?.querySelector<HTMLElement>("button, a")?.focus();
}

defineExpose({ focus });
</script>

<template>
    <span ref="box" class="relative inline-flex">
        <Tooltip :text="tip" :side="tipSide === 'left' ? 'left' : 'above'">
            <template #default="{ describedBy }">
                <Button
                    v-bind="$attrs"
                    variant="icon"
                    :aria-label="label"
                    :aria-describedby="describedBy"
                    :aria-pressed="isPressed === undefined ? undefined : isPressed"
                    :aria-expanded="expanded"
                    :aria-controls="controls"
                >
                    <Icon :name="icon" :size="iconSize" />
                </Button>
            </template>
        </Tooltip>
        <slot />
    </span>
</template>
