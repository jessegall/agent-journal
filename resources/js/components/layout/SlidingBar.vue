<script setup lang="ts">
/**
 * A bar above a page that slides open and closed while what stands below moves along. It keeps what it showed until it is
 * closed, and one that is there when the page is drawn stands there at once.
 */

// ----------[ Setup ]----------

defineProps<{
    isShown: boolean;
}>();

const SLIDE =
    "transition-[grid-template-rows,opacity] duration-(--duration-view) ease-journal motion-reduce:transition-none";

const CLOSED = "grid-rows-[0fr]! opacity-0";
</script>

<template>
    <Transition
        :enter-active-class="SLIDE"
        :enter-from-class="CLOSED"
        :leave-active-class="SLIDE"
        :leave-to-class="CLOSED"
    >
        <template v-if="isShown">
            <div class="grid flex-none grid-rows-[1fr]" data-sliding-bar>
                <div class="min-h-0 overflow-hidden"><slot /></div>
            </div>
        </template>
    </Transition>
</template>
