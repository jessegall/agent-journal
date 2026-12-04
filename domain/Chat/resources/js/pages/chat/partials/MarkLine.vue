<script setup lang="ts">
import type { DockCardEnvelope } from "@shared/dockCards";
import Stack from "@components/layout/Stack.vue";
import QuietLine from "./QuietLine.vue";

/**
 * A chat mark, such as a skill loaded or a model changed: one line in its card's icon and tone, a spinner while its
 * fact goes on, and the time it showed; a mark of the whole chat, such as a compaction, runs across it between rules.
 * Clicking it opens its dialog.
 */
defineProps<{ card: DockCardEnvelope; time: string; createdAt: string }>();

const emit = defineEmits<{ open: [] }>();
</script>

<template>
    <Stack
        row
        gap="wide"
        :class="card.header.width === 'full' ? 'w-full self-stretch' : 'self-start'"
        :data-mark-width="card.header.width"
    >
        <template v-if="card.header.width === 'full'">
            <span aria-hidden="true" class="h-px flex-1 bg-line" />
        </template>
        <QuietLine
            :icon="card.header.icon"
            :tone="card.header.state?.tone"
            :is-busy="card.header.state?.mark === 'busy'"
            :title="time"
            @click="emit('open')"
        >
            {{ card.accessibleName }}
            <time :datetime="createdAt" class="ml-1.5 text-text-3 tabular-nums" data-event-time>{{ time }}</time>
        </QuietLine>
        <template v-if="card.header.width === 'full'">
            <span aria-hidden="true" class="h-px flex-1 bg-line" />
        </template>
    </Stack>
</template>
