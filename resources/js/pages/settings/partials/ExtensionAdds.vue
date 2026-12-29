<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ExtensionAddsData } from "@/generated/types/core";

/**
 * What a version of an extension adds: each sort with its names and how many. A long list of names unfolds in place.
 */

// ----------[ Setup ]----------

defineProps<{
    adds: ExtensionAddsData[];
}>();

// ----------[ State ]----------

const unfolded = ref<string[]>([]);

// ----------[ Methods ]----------

function toggle(sort: string): void {
    unfolded.value = unfolded.value.includes(sort)
        ? unfolded.value.filter((name) => name !== sort)
        : [...unfolded.value, sort];
}
</script>

<template>
    <div class="border-t border-line">
        <template v-for="row in adds" :key="row.name">
            <div class="flex min-h-12 items-center gap-3 border-b border-line py-1.75">
                <span class="min-w-0 flex-1">
                    <b class="block text-body font-medium text-text">{{ row.name }}</b>
                    <span class="block text-field text-text-3">
                        {{ unfolded.includes(row.name) ? [row.what, ...row.folded].join(", ") : row.what }}
                    </span>
                    <template v-if="row.folded.length">
                        <GhostButton
                            size="small"
                            class="-ml-2"
                            :aria-expanded="unfolded.includes(row.name)"
                            @click="toggle(row.name)"
                        >
                            {{ unfolded.includes(row.name) ? row.fewerLabel : row.moreLabel }}
                        </GhostButton>
                    </template>
                </span>
                <span class="text-body text-text-2 tabular-nums">{{ row.count }}</span>
            </div>
        </template>
    </div>
</template>
