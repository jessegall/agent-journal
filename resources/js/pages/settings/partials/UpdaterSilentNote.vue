<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import { timeOfDayToTheSecond } from "@shared/format";

/**
 * The note the Engine tab shows while the updater reports nothing: since when its states are, and how to start it.
 */
defineProps<{ lastObserved: string | null }>();
</script>

<template>
    <NoteBox role="status" class="m-4 bg-raised">
        <template #leading><Icon name="alert" :size="16" class="text-tone-warn" /></template>
        <div>
            <strong class="font-medium text-text">The updater is not reporting</strong>
            <p>
                <template v-if="lastObserved">
                    The states and logs are from {{ timeOfDayToTheSecond(lastObserved) }}.
                </template>
                Start it on the machine with
                <code class="font-mono">docker compose --profile updater up -d updater</code>.
            </p>
        </div>
    </NoteBox>
</template>
