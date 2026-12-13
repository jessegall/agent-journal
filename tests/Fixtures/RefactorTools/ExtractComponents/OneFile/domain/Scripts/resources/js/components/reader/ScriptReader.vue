<script setup lang="ts">
import Button from "@components/button/Button.vue";

/**
 * A script with what happened to it above its source.
 */
defineProps<{ source: string; offered: string | null; takenLines: string }>();
defineEmits<{ take: [text: string]; undo: [] }>();
</script>

<template>
    <section class="flex min-h-0 flex-col">
        <template v-if="offered !== null">
            <div
                class="flex flex-none items-center gap-3 border-b border-line px-4 py-2 text-small text-text-2"
                role="status"
                data-script-offered
            >
                <span class="min-w-0 flex-1">This script was changed while you were typing.</span>
                <Button variant="bordered" size="small" data-script-take-over @click="$emit('take', offered)">
                    Take that version
                </Button>
            </div>
        </template>
        <div
            class="flex flex-none items-center gap-3 border-b border-line px-4 py-2 text-small text-text-2"
            role="status"
            data-script-taken
        >
            <span class="min-w-0 flex-1">{{ takenLines }}</span>
            <Button variant="bordered" size="small" data-script-undo @click="$emit('undo')">Undo</Button>
        </div>
        <pre>{{ source }}</pre>
    </section>
</template>
