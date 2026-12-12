<script setup lang="ts">
import { useId } from "vue";
import DialogRoot from "./DialogRoot.vue";
import Scrim from "./Scrim.vue";

defineProps<{ open: boolean; title: string; description?: string; initialFocus?: string }>();
defineEmits<{ close: [] }>();
const titleId = useId();
const descriptionId = useId();
</script>

<template>
    <DialogRoot :open="open" position="top-180" :initial-focus="initialFocus" @close="$emit('close')">
        <Scrim @close="$emit('close')" />
        <div
            role="alertdialog"
            aria-modal="true"
            :aria-labelledby="titleId"
            :aria-describedby="description ? descriptionId : undefined"
            tabindex="-1"
            class="relative z-(--z-dialog) mx-4 w-full max-w-[400px] overflow-hidden rounded-card border border-border-2 bg-raised shadow-(--shadow-window) outline-none"
        >
            <div class="flex items-start gap-3.5 p-5">
                <span
                    class="grid size-9 shrink-0 place-items-center rounded-full border border-danger-line bg-danger-soft text-danger"
                >
                    <slot name="mark" />
                </span>
                <div class="flex flex-col gap-1">
                    <h2 :id="titleId" class="text-base font-semibold">{{ title }}</h2>
                    <template v-if="description">
                        <p :id="descriptionId" class="text-field text-text-2">{{ description }}</p>
                    </template>
                </div>
            </div>
            <footer class="flex justify-end gap-2 border-t border-line bg-bg-2 px-5 py-3">
                <slot name="footer" />
            </footer>
        </div>
    </DialogRoot>
</template>
