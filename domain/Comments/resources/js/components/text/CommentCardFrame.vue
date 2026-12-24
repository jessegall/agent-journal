<script setup lang="ts">
import Sheet from "@components/dialog/Sheet.vue";

/**
 * The frame of the card at some words: it floats over the text and scrolls along with it, and on a phone it is a sheet
 * that keeps the text in sight.
 */

// ----------[ Setup ]----------

defineProps<{
    isOpen: boolean;
    isPhone: boolean;
    label: string;
    place: Record<string, string>;
    startsWriting: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <template v-if="isPhone">
        <Sheet
            :is-open="isOpen"
            :label="label"
            keeps-page-in-sight
            :initial-focus="startsWriting ? 'textarea' : undefined"
            @close="emit('close')"
        >
            <slot />
        </Sheet>
    </template>
    <template v-else>
        <Transition
            enter-active-class="transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            enter-from-class="translate-y-1 opacity-0 motion-reduce:translate-y-0 motion-reduce:opacity-100"
        >
            <div
                v-if="isOpen"
                role="dialog"
                :aria-label="label"
                class="pointer-events-auto absolute z-(--z-comment) w-[min(360px,100%)] rounded-menu border border-border-2 bg-raised text-text shadow-pop"
                :style="place"
                data-comment-card-frame
            >
                <slot />
            </div>
        </Transition>
    </template>
</template>
