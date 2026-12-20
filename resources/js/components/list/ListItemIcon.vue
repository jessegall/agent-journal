<script setup lang="ts">
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconCornerMark from "@components/icon/IconCornerMark.vue";
import type { IconStatus } from "@/generated/types/core";

/**
 * The icon a list item or a card leads with, in its square tile: its form shows the record's state, and a mark on the
 * corner says that somebody is needed or that it failed; small on a card's line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name?: IconName;
    state?: IconStatus | null;
    stateLabel?: string;
    tone?: "danger";
    size?: "sm";
}>();

// ----------[ Computed ]----------

const hasFailed = computed(() => props.state === "failed");
const hasCornerMark = computed(() => hasFailed.value || props.state === "waiting" || props.state === "testing");
</script>

<template>
    <span
        class="relative grid shrink-0 place-items-center"
        :class="[
            tone === 'danger' ? 'border-danger-line bg-danger-soft text-danger' : 'border-line bg-chip text-text-2',
            size === 'sm' ? 'size-[22px] rounded-md' : 'size-8 rounded-field border',
        ]"
    >
        <slot>
            <template v-if="name"><Icon :name="name" :size="size === 'sm' ? 13 : 16" :state="state" /></template>
        </slot>
        <template v-if="hasCornerMark">
            <IconCornerMark :has-failed="hasFailed" :label="stateLabel" />
        </template>
    </span>
</template>
