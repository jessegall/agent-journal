<script setup lang="ts">
import { computed, watch } from "vue";
import { shownHint } from "@shared/examplePage";

/**
 * Says what a press in an example would have done, right under the control that was pressed, for a moment.
 */

// ----------[ Setup ]----------

const SHOWN_MILLISECONDS = 2500;
const HEIGHT = 32;
const GAP = 6;
const EDGE = 8;

// ----------[ Computed ]----------

const place = computed(() => {
    const control = shownHint.value?.place;

    if (!control) return {};

    const fitsBelow = control.bottom + GAP + HEIGHT < window.innerHeight;
    const top = `${fitsBelow ? control.bottom + GAP : control.top - GAP - HEIGHT}px`;
    const isAtRight = control.left + control.width / 2 > window.innerWidth / 2;

    if (isAtRight) return { top, right: `${Math.max(EDGE, window.innerWidth - control.right)}px` };

    return { top, left: `${Math.max(EDGE, control.left)}px` };
});

// ----------[ Watchers ]----------

watch(shownHint, (hint, _before, onCleanup) => {
    if (hint === null) return;

    const timer = window.setTimeout(() => (shownHint.value = null), SHOWN_MILLISECONDS);

    onCleanup(() => window.clearTimeout(timer));
});
</script>

<template>
    <Teleport to="body">
        <div role="status">
            <template v-if="shownHint">
                <p
                    class="pointer-events-none fixed z-(--z-menu) max-w-[calc(100vw-1rem)] rounded-control border border-border-2 bg-raised px-2 py-1 text-field text-text shadow-pop"
                    :style="place"
                    data-example-hint
                >
                    {{ shownHint.text }}
                </p>
            </template>
        </div>
    </Teleport>
</template>
