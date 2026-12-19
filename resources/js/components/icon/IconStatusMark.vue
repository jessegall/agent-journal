<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { IconMark } from "@/generated/types/core";

/**
 * A round mark on the corner of an icon's tile, half the tile's width so it grows and shrinks with it, saying where
 * the record or run it stands for is: locked, busy, waiting for somebody (three dots on amber), done (a white tick on
 * green), failed (a white ! on red), ended, on the user's machine (a laptop on green) or on GitHub (its mark on dark).
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        status: IconMark;
        label?: string;
    }>(),
    {
        label: undefined,
    },
);

const FILLS: Record<IconMark, string> = {
    locked: "bg-bg text-text-2",
    busy: "bg-bg",
    waiting: "bg-tone-warn text-bg",
    done: "bg-tone-good text-white",
    failed: "bg-danger text-white",
    ended: "bg-bg",
    local: "bg-tone-good text-white",
    github: "bg-text text-bg",
};
</script>

<template>
    <span
        class="absolute -right-[18%] -bottom-[18%] grid aspect-square w-1/2 place-items-center rounded-full ring-2 ring-bg [container-type:size]"
        :class="FILLS[status]"
        role="img"
        :aria-label="label"
        :title="label"
        data-icon-status
    >
        <SwitchCase :value="status">
            <template #locked>
                <Icon name="lock" :size="10" />
            </template>
            <template #done>
                <span class="text-[70cqh] leading-none font-bold">✓</span>
            </template>
            <template #failed>
                <span class="text-[75cqh] leading-none font-bold">!</span>
            </template>
            <template #waiting>
                <span class="text-[60cqh] leading-none font-bold tracking-tighter">···</span>
            </template>
            <template #busy>
                <Spinner class="size-[80cqh]!" />
            </template>
            <template #local>
                <Icon name="laptop" class="size-[62cqh]!" />
            </template>
            <template #github>
                <Icon name="github" class="size-[62cqh]!" />
            </template>
            <template #ended>
                <span class="size-[45%] rounded-full bg-text-4" />
            </template>
        </SwitchCase>
    </span>
</template>
