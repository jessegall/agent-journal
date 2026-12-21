<script setup lang="ts">
import { computed } from "vue";
import { commandPartsOf } from "../../commandParts";
import { useShownPaths } from "@shared/shownPath";

/**
 * A command whose program stays where it is while its arguments change: an argument that differs from the one before at
 * its place rolls up, and one that stays glides aside when the words before it get longer or shorter.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    subject: string;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const parts = computed(() => commandPartsOf(shown(props.subject)));

// ----------[ Methods ]----------

// A leaving part is taken out of the row, so it is held at the place it had.
function holdInPlace(part: Element): void {
    if (part instanceof HTMLElement) part.style.left = `${part.offsetLeft}px`;
}
</script>

<template>
    <span class="flex h-6 min-w-0 items-center overflow-hidden whitespace-pre">
        <span class="flex-none" data-chat-activity-title>{{ title }}</span>
        <TransitionGroup
            tag="span"
            name="roll-part"
            class="relative ml-1.5 flex h-6 min-w-0 flex-1 items-center font-normal text-text-4/60"
            data-chat-activity-subject
            @before-leave="holdInPlace"
        >
            <span
                v-for="(part, index) in parts"
                :key="part.key"
                :class="index === parts.length - 1 ? 'min-w-0 truncate' : 'flex-none'"
                data-chat-activity-part
            >
                {{ index === parts.length - 1 ? part.text : `${part.text} ` }}
            </span>
        </TransitionGroup>
    </span>
</template>

<style>
.roll-part-enter-active,
.roll-part-leave-active,
.roll-part-move {
    transition:
        opacity 180ms ease,
        transform 180ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.roll-part-leave-active {
    position: absolute;
}

.roll-part-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.roll-part-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}

@media (prefers-reduced-motion: reduce) {
    .roll-part-enter-active,
    .roll-part-leave-active,
    .roll-part-move {
        transition: opacity 180ms ease;
    }
}
</style>
