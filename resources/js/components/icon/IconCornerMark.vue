<script setup lang="ts">
/**
 * The small round mark on the corner of an icon: a yellow ! when somebody is needed, a red cross when it failed. It
 * takes half the width of what it stands on, at least 9 px, and a ring in the colour behind that.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        hasFailed?: boolean;
        label?: string;
    }>(),
    {
        hasFailed: false,
        label: undefined,
    },
);
</script>

<template>
    <span
        class="absolute -right-[max(18%,4px)] -bottom-[max(18%,4px)] grid aspect-square w-1/2 min-w-[9px] place-items-center rounded-full leading-none font-bold ring-2 ring-(--icon-ground,var(--bg)) [container-type:size]"
        :class="hasFailed ? 'bg-danger-fill text-on-danger' : 'bg-tone-warn text-bg'"
        role="img"
        :aria-label="label"
        :title="label"
        data-icon-corner
    >
        <span class="text-[70cqh]">{{ hasFailed ? "×" : "!" }}</span>
    </span>
</template>
