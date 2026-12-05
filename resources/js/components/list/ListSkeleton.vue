<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import ListItem from "./ListItem.vue";

withDefaults(
    defineProps<{ label: string; count?: number; variant?: "single" | "two"; lead?: boolean; trail?: boolean }>(),
    { count: 4, variant: "single" },
);

const WIDTHS = ["64%", "48%", "78%", "56%"];
</script>

<template>
    <ul class="divide-y divide-border" :aria-label="label" aria-busy="true">
        <template v-for="item in count" :key="item">
            <li aria-hidden="true">
                <ListItem :variant="variant" static>
                    <template v-if="lead" #lead>
                        <SkeletonBar height="icon" />
                    </template>
                    <template #title>
                        <SkeletonBar height="item" :width="WIDTHS[(item - 1) % WIDTHS.length]" />
                    </template>
                    <template v-if="variant === 'two'" #subline>
                        <SkeletonBar height="argument" width="38%" />
                    </template>
                    <template v-if="trail" #trail>
                        <SkeletonBar height="item" width="48px" />
                    </template>
                </ListItem>
            </li>
        </template>
    </ul>
</template>
