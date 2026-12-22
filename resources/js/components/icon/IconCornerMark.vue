<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * The small round mark on the corner of an icon: a yellow ! when somebody is needed, a red cross when it failed, a green
 * tick when it went well, a dot while it works and an open ring while nothing happens. A mark takes half the width of what it stands on, at least 9 px, and
 * a ring in the colour behind that.
 */

// ----------[ Types ]----------

export type CornerMark = "waiting" | "failed" | "done" | "working" | "resting";

// ----------[ Setup ]----------

defineProps<{
    mark: CornerMark;
    label?: string;
}>();

const COLOURS: Record<CornerMark, string> = {
    waiting: "bg-tone-warn text-bg",
    failed: "bg-danger-fill text-on-danger",
    done: "bg-tone-good text-bg",
    working: "bg-tone-work scale-75",
    resting: "border-[1.5px] border-text-3 bg-(--icon-ground,var(--bg)) scale-75",
};
</script>

<template>
    <span
        class="absolute -right-[max(18%,4px)] -bottom-[max(18%,4px)] grid aspect-square w-1/2 min-w-[9px] place-items-center rounded-full leading-none font-bold ring-2 ring-(--icon-ground,var(--bg)) [container-type:size]"
        :class="COLOURS[mark]"
        role="img"
        :aria-label="label"
        :title="label"
        :data-icon-corner="mark"
    >
        <SwitchCase :value="mark">
            <template #waiting><span class="text-[70cqh]">!</span></template>
            <template #failed><span class="text-[70cqh]">×</span></template>
            <template #done><Icon name="tick" :size="8" bold /></template>
        </SwitchCase>
    </span>
</template>
