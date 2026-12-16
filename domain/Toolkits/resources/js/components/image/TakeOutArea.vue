<script setup lang="ts">
import { computed, shallowRef, watch } from "vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { translate } from "@shared/translate";

/**
 * Covers the list of toolkits while one is dragged off an image, as dropping it there takes it out.
 */

// ----------[ State ]----------

const box = shallowRef<DOMRect | null>(null);

// ----------[ Computed ]----------

const isTakingOut = computed(() => toolkitDrag.drag.value?.item.isFromImage === true);
const isOver = computed(() => toolkitDrag.drag.value?.over?.zone === "list");

const position = computed(() => ({
    left: `${box.value?.left ?? 0}px`,
    top: `${box.value?.top ?? 0}px`,
    width: `${box.value?.width ?? 0}px`,
    height: `${box.value?.height ?? 0}px`,
}));

// ----------[ Watchers ]----------

watch(isTakingOut, (isNow) => {
    box.value = isNow ? (document.querySelector("[data-list-pane]")?.getBoundingClientRect() ?? null) : null;
});
</script>

<template>
    <template v-if="isTakingOut && box">
        <Teleport to="body">
            <div
                class="pointer-events-none fixed z-30 grid position-items-center"
                :class="isOver ? 'bg-sel/85' : 'bg-bg/70'"
                :style="position"
                data-take-out-area
            >
                <span class="rounded-field border border-dashed border-border-3 bg-bg px-3.5 py-2 text-field text-text">
                    {{ translate("toolkits.frontend.image.drop_out") }}
                </span>
            </div>
        </Teleport>
    </template>
</template>
