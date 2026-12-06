<script setup lang="ts">
import ItemAction from "@domain/chat/components/button/ItemAction.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";

/**
 * The line at the top of a terminal that has earlier lines: it reads the next page of them when pressed, says so while
 * reading, and offers to try again when a read failed.
 */
defineProps<{ isReading: boolean; hasFailed: boolean }>();
defineEmits<{ read: [] }>();
</script>

<template>
    <div class="pt-1.5 text-term-dim" data-earlier-lines>
        <template v-if="isReading">
            <SkeletonLines bare height="argument" :count="2" label="Reading earlier lines" class="pb-1.5" />
        </template>
        <template v-else>
            <ItemAction appearance="log" class="text-term-dim hover:text-term-text" @click="$emit('read')">
                {{ hasFailed ? "Earlier lines could not be read. Try again" : "Show earlier lines" }}
            </ItemAction>
        </template>
    </div>
</template>
