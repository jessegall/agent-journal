<script setup lang="ts">
import { computed, inject, ref, shallowRef, watch } from "vue";
import LoadingBar from "@components/feedback/LoadingBar.vue";
import { recordCardOpenKey } from "@shared/recordCardOpen";
import type { ArtifactCardData, ArtifactPreviewPageData } from "@generated/types/artifacts";
import ScreenStrip from "../components/ScreenStrip.vue";
import { useArtifactPreviews } from "../composables/useArtifactPreviews";

/**
 * What stands under an artifact's title on its card: its screens drawn small in one strip. Nothing is read while the
 * card is closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ArtifactCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const shown = shallowRef<ArtifactPreviewPageData | null>(null);

// ----------[ Composables ]----------

const isOpen = inject(recordCardOpenKey, ref(false));
const held = useArtifactPreviews(() => (isOpen.value ? `${props.card.artifactId}_1` : null));

// ----------[ Computed ]----------

const screens = computed(() => shown.value?.screens ?? []);
const isLoading = computed(() => isOpen.value && held.value === undefined);

// ----------[ Watchers ]----------

watch(held, show, { immediate: true });
watch(isOpen, (open) => !open && (shown.value = null));

// ----------[ Methods ]----------

function show(page: ArtifactPreviewPageData | null | undefined): void {
    if (page !== undefined) shown.value = page;
}
</script>

<template>
    <div class="relative px-3 pt-0.5 pb-3">
        <template v-if="isOpen">
            <LoadingBar :is-loading="isLoading" />
            <template v-if="screens.length">
                <ScreenStrip :screens="screens" />
            </template>
        </template>
    </div>
</template>
