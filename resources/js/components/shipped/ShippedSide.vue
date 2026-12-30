<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ShippedRunData } from "@/generated/types/core";

/**
 * One side of a comparison: its lines, the different ones marked, and long stretches of equal ones folded away.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    runs: ShippedRunData[];
    isMarked: boolean;
}>();

// ----------[ State ]----------

const opened = ref<number[]>([]);

// ----------[ Methods ]----------

function isFolded(run: ShippedRunData, index: number): boolean {
    return run.foldedLabel !== null && !opened.value.includes(index);
}
</script>

<template>
    <div class="min-w-0 px-6 py-3" data-shipped-side>
        <div class="mb-1.5 text-small text-text-3 @2xl:hidden">{{ label }}</div>
        <template v-for="(run, index) in runs" :key="index">
            <template v-if="isFolded(run, index)">
                <BaseButton
                    class="flex min-h-7 items-center gap-1.5 text-small text-text-3 hover:text-text pointer-coarse:min-h-11"
                    data-shipped-fold
                    @click="opened.push(index)"
                >
                    <Icon name="chevron" :size="12" />
                    <span>{{ run.foldedLabel }}</span>
                </BaseButton>
            </template>
            <template v-else>
                <template v-for="(line, place) in run.lines" :key="place">
                    <p class="min-h-5 text-body leading-6 wrap-anywhere whitespace-pre-wrap text-text">
                        <span
                            :class="{
                                'rounded-control bg-[color-mix(in_srgb,var(--color-tone-good)_18%,transparent)] box-decoration-clone px-0.5':
                                    isMarked && line.isDifferent,
                            }"
                            :data-shipped-different="isMarked && line.isDifferent ? '' : undefined"
                        >
                            {{ line.text }}
                        </span>
                    </p>
                </template>
            </template>
        </template>
    </div>
</template>
