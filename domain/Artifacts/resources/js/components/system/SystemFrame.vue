<script setup lang="ts">
import { useElementVisibility } from "@vueuse/core";
import { computed, ref, useTemplateRef, watch } from "vue";
import type { ScreenFrameData } from "@generated/types/artifacts";
import ScreenFrame from "../ScreenFrame.vue";

/**
 * The drawing of a component in a closed frame, made smaller to fit, which gets its frame only once it has been in sight.
 */

// ----------[ Setup ]----------

defineProps<{
    frame: ScreenFrameData;
}>();

// ----------[ State ]----------

const wasSeen = ref(false);

// ----------[ Composables ]----------

const isInSight = useElementVisibility(useTemplateRef<HTMLElement>("room"), { rootMargin: "200px" });

// ----------[ Computed ]----------

const isShown = computed(() => wasSeen.value || isInSight.value);

// ----------[ Watchers ]----------

watch(isInSight, (seen) => (wasSeen.value = wasSeen.value || seen), { immediate: true });
</script>

<template>
    <div ref="room" class="flex h-full w-full min-w-0 items-center justify-center overflow-hidden" data-system-frame>
        <template v-if="isShown"><ScreenFrame :frame="frame" is-contained /></template>
    </div>
</template>
