<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Chat from "@domain/chat/pages/chat/Chat.vue";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * A chat of the journal with the notes beside it. The import above gives the journal's own chat, so its tabs, pins and
 * cards stay as they are.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const page = usePage<ChatShowPage & { notes?: string[] }>();
</script>

<template>
    <!-- While the package is switched off no notes come along, and the chat stands alone. -->
    <Chat v-if="!page.props.notes" v-bind="page.props" />
    <div v-else class="grid h-full grid-cols-[213px_1fr]">
        <ul class="overflow-y-auto border-r border-border p-3" data-notes>
            <li v-for="(note, place) in page.props.notes" :key="place" class="truncate">{{ note }}</li>
        </ul>
        <Chat v-bind="page.props" />
    </div>
</template>
