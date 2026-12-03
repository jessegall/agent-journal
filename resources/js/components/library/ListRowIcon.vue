<script setup lang="ts">
import Icon, { type IconName } from "./Icon.vue";
import Spinner from "./Spinner.vue";
import SwitchCase from "./SwitchCase.vue";
import type { RowMark } from "@/generated/types/core";

/**
 * The icon a list row leads with, in its square tile, with the row's state as a small round mark on its corner,
 * named for a screen reader.
 */
defineProps<{ name: IconName; mark?: RowMark | null; markLabel?: string }>();
</script>

<template>
    <span class="relative grid size-8 shrink-0 place-items-center rounded-field border border-line bg-chip text-text-2">
        <Icon :name="name" :size="16" />
        <template v-if="mark">
            <span class="absolute -right-1 -bottom-1 grid size-3.5 place-items-center rounded-full bg-bg" role="img"
                :aria-label="markLabel" :title="markLabel" data-row-mark>
                <SwitchCase :value="mark">
                    <template #done><Icon name="tick" :size="11" class="text-tone-good" /></template>
                    <template #failed><Icon name="alert" :size="11" class="text-danger" /></template>
                    <template #busy><Spinner /></template>
                </SwitchCase>
            </span>
        </template>
    </span>
</template>
