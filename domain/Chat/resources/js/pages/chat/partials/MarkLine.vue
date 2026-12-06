<script setup lang="ts">
import type { DockCardEnvelope } from "@generated/types/chat";
import Stack from "@components/layout/Stack.vue";
import TitleValue from "./TitleValue.vue";
import QuietLine from "./QuietLine.vue";

/**
 * A chat mark, such as a skill loaded or a model changed: what happened, then a dot and its value in smaller muted
 * text, in its card's icon and tone with a spinner while its fact goes on; a mark of the whole chat, such as a
 * compaction, runs across it between rules. Clicking it opens its dialog, which shows the time.
 */
defineProps<{ card: DockCardEnvelope }>();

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
            @click="emit('open')"
        >
            {{ card.header.title }}
            <template v-if="card.header.value">
                <TitleValue :value="card.header.value" />
            </template>
        </QuietLine>
        <template v-if="card.header.width === 'full'">
            <span aria-hidden="true" class="h-px flex-1 bg-line" />
        </template>
    </Stack>
</template>
