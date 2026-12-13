<script setup lang="ts">
import type { ReaderLineData } from "@/generated/types/core";

/**
 * The lines of a reader's section, each with its note beside it, such as a time or a number.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: readonly ReaderLineData[];
}>();
</script>

<template>
    <ol class="space-y-1 text-body">
        <template v-for="(line, index) in lines" :key="index">
            <li class="flex gap-3">
                <span class="flex-1 whitespace-pre-wrap text-text" v-text="line.text" />
                <template v-if="line.note">
                    <span class="text-text-3">{{ line.note }}</span>
                </template>
            </li>
        </template>
    </ol>
</template>
