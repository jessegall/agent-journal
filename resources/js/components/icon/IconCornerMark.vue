<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { CornerMark } from "./cornerMarks";

/**
 * The small round mark on the corner of an icon: a yellow ! when somebody is needed, a red cross when it failed, a
 * green tick when it went well, a dot while it works and an open ring while nothing happens. It takes half the width
 * of what it stands on, at least 9 px, and a ring in the colour behind that.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: CornerMark;
    label?: string;
    isInline?: boolean;
    hideTitle?: boolean;
}>();

const COLOURS: Record<CornerMark, string> = {
    waiting: "bg-tone-warn text-bg",
    failed: "bg-danger-fill text-on-danger",
    done: "bg-tone-good text-bg",
    working: "bg-tone-work scale-75",
    resting: "border-[1.5px] border-text-3 bg-(--icon-ground,var(--bg)) scale-75",
    "built-in": "border-2 border-text-3 bg-bg text-text-3",
    changed: "bg-text-3 text-bg",
    plugin: "border-2 border-text-3 bg-bg text-text-3",
};
</script>

<template>
    <span
        class="grid aspect-square place-items-center rounded-full leading-none font-bold [container-type:size]"
        :class="[
            COLOURS[mark],
            isInline
                ? 'size-4'
                : 'absolute -right-[max(18%,4px)] -bottom-[max(18%,4px)] w-1/2 min-w-[9px] ring-2 ring-(--icon-ground,var(--bg))',
        ]"
        role="img"
        :aria-label="label"
        :title="hideTitle ? undefined : label"
        :data-icon-corner="mark"
    >
        <SwitchCase :value="mark">
            <template #waiting><span class="text-[70cqh]">!</span></template>
            <template #failed><span class="text-[70cqh]">×</span></template>
            <template #done><Icon name="tick" :size="8" bold /></template>
            <template #built-in><Icon name="journal-filled" :size="8" /></template>
            <template #changed><Icon name="pencil-filled" :size="8" /></template>
            <template #plugin><Icon name="plug-filled" :size="8" /></template>
        </SwitchCase>
    </span>
</template>
