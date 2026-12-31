<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ToastAction, ToastTone } from "@shared/toasts";

/**
 * A notice card in the frame's corner: an icon in its tone, its text and Close, with a line along its bottom that runs
 * down while it waits to leave and stops while the pointer rests on it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    tone: ToastTone;
    action?: ToastAction;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TONE_ICONS = {
    good: "tick",
    danger: "alert",
    info: "info",
} as const;

const TONE_CLASSES = {
    good: "text-tone-good",
    danger: "text-danger",
    info: "text-text-3",
} as const;

const TONE_ROLES = {
    good: "status",
    danger: "alert",
    info: "status",
} as const;

const CLOSE_LABEL = translate("core.frontend.words.close");
</script>

<template>
    <div
        :role="TONE_ROLES[tone]"
        class="group/toast pointer-events-auto relative flex w-80 max-w-[calc(100vw-2rem)] items-start gap-2.5 overflow-hidden rounded-card border border-border-2 bg-raised py-2.5 pr-2 pl-3 text-small text-text shadow-pop"
        data-toast
        :data-toast-tone="tone"
    >
        <span class="mt-0.5 flex-none" :class="TONE_CLASSES[tone]"><Icon :name="TONE_ICONS[tone]" :size="16" /></span>
        <p class="min-w-0 flex-1 py-0.5 [overflow-wrap:anywhere]" v-text="text" />
        <button
            v-if="action"
            type="button"
            class="flex-none py-0.5 text-text-2 hover:text-text"
            data-toast-action
            @click="(action.run(), emit('close'))"
        >
            {{ action.label }}
        </button>
        <CloseButton size="xs" :label="CLOSE_LABEL" data-toast-close @click="emit('close')" />
        <span
            class="toast-countdown absolute bottom-0 left-0 h-0.5 w-full origin-left bg-current opacity-40 group-hover/toast:[animation-play-state:paused]"
            :class="TONE_CLASSES[tone]"
            aria-hidden="true"
            data-toast-countdown
            @animationend="emit('close')"
        />
    </div>
</template>
