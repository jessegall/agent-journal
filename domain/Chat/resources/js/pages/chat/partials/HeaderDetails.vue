<script setup lang="ts">
import type { DockHeader } from "@generated/types/chat";
import DockElement from "../../../components/dock/DockElement.vue";

/**
 * The small facts a card's owner puts in its header beside its state, such as how long it ran and how it ended, one
 * after another with a dot between them.
 */
defineProps<{ header: DockHeader; path: string }>();
</script>

<template>
    <span class="flex shrink-0 items-center gap-1.5 text-badge text-text-3" data-header-details>
        <template v-for="(detail, index) in header.details" :key="detail.key">
            <template v-if="index > 0">
                <span aria-hidden="true">·</span>
            </template>
            <DockElement :node="detail" :path="`${path}/${detail.key}`" />
        </template>
    </span>
</template>
