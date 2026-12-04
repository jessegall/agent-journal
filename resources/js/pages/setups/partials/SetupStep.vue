<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import { dismiss } from "@/routes/setups";
import type { SetupCursorData } from "@generated/types/setups";

/**
 * One step of a setup in its own frame: a quiet header with the setup's name and the button that sets it aside, and
 * the step's title, line and action centred below. The step's page says what its action sends.
 */
const props = defineProps<{ cursor: SetupCursorData; title: string; line: string; actionLabel: string }>();
const emit = defineEmits<{ act: [] }>();

function setAside(): void {
    router.post(dismiss(props.cursor.runId).url, { revision: props.cursor.revision });
}
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-bg text-text" data-setup-step>
        <header class="flex h-12 items-center justify-between px-4">
            <span class="text-small text-text-3" data-setup-title>{{ cursor.setupTitle }}</span>
            <Button variant="ghost" size="sm" data-setup-dismiss @click="setAside">{{ cursor.dismissLabel }}</Button>
        </header>
        <main class="flex flex-1 items-center justify-center px-4 pb-16">
            <div class="flex w-full max-w-[520px] flex-col items-center gap-6 text-center">
                <div class="flex flex-col gap-2">
                    <h1 class="text-title font-semibold">{{ title }}</h1>
                    <p class="text-text-2">{{ line }}</p>
                </div>
                <Button variant="primary" data-setup-action @click="emit('act')">{{ actionLabel }}</Button>
            </div>
        </main>
    </div>
</template>
