<script setup lang="ts">
import { useElementSize } from "@vueuse/core";
import { computed, inject, ref, shallowRef, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import LoadingBar from "@components/feedback/LoadingBar.vue";
import { recordCardOpenKey } from "@shared/recordCardOpen";
import { translate } from "@shared/translate";
import type { ArtifactCardData, ArtifactPreviewPageData } from "@generated/types/artifacts";
import ScreenPreview from "../components/ScreenPreview.vue";
import { useArtifactPreviews } from "../composables/useArtifactPreviews";

/**
 * What stands under an artifact's title on its card: its screens drawn small, three beside each other and two in a
 * narrow card, with arrows to the others. Nothing is read while the card is closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ArtifactCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

const NARROW = 420;

// ----------[ State ]----------

const first = ref(1);
const shown = shallowRef<{ first: number; page: ArtifactPreviewPageData } | null>(null);

// ----------[ Composables ]----------

const isOpen = inject(recordCardOpenKey, ref(false));
const room = useElementSize(useTemplateRef<HTMLElement>("box"));
const held = useArtifactPreviews(() => (isOpen.value ? `${props.card.artifactId}_${first.value}` : null));

// ----------[ Computed ]----------

const perRow = computed(() => (room.width.value > 0 && room.width.value < NARROW ? 2 : 3));
const screens = computed(() => shown.value?.page.screens.slice(0, perRow.value) ?? []);
const total = computed(() => shown.value?.page.total ?? 0);
const from = computed(() => shown.value?.first ?? 1);
const to = computed(() => from.value + screens.value.length - 1);
const isPaged = computed(() => total.value > perRow.value);
const isLoading = computed(() => isOpen.value && held.value === undefined);
const range = computed(() =>
    translate("artifacts.frontend.previews.range", { from: from.value, to: to.value, total: total.value }),
);

// ----------[ Watchers ]----------

watch(held, show, { immediate: true });
watch(isOpen, (open) => !open && (shown.value = null));

// ----------[ Methods ]----------

function show(page: ArtifactPreviewPageData | null | undefined): void {
    if (page === undefined) return;

    if (page && page.screens.length === 0 && first.value > 1) {
        first.value = 1;

        return;
    }

    shown.value = page && { first: first.value, page };
}

function previous(): void {
    first.value = Math.max(1, from.value - perRow.value);
}

function next(): void {
    first.value = from.value + perRow.value;
}
</script>

<template>
    <div ref="box" class="relative px-3 pt-0.5 pb-3">
        <template v-if="isOpen">
            <LoadingBar :is-loading="isLoading" />
            <template v-if="screens.length">
                <div class="flex items-center gap-1">
                    <template v-if="isPaged">
                        <IconButton
                            icon="chevron"
                            class="rotate-180"
                            :label="translate('artifacts.frontend.previews.previous')"
                            :tooltip="false"
                            :disabled="from <= 1 || isLoading"
                            data-previews-previous
                            @click="previous"
                        />
                    </template>
                    <div class="grid min-w-0 flex-1 gap-2" :class="perRow === 2 ? 'grid-cols-2' : 'grid-cols-3'">
                        <template v-for="screen in screens" :key="screen.href">
                            <ScreenPreview :screen="screen" />
                        </template>
                    </div>
                    <template v-if="isPaged">
                        <IconButton
                            icon="chevron"
                            :label="translate('artifacts.frontend.previews.next')"
                            :tooltip="false"
                            :disabled="to >= total || isLoading"
                            data-previews-next
                            @click="next"
                        />
                    </template>
                </div>
                <template v-if="isPaged">
                    <p class="pt-2 text-center text-small text-text-3" data-previews-range>{{ range }}</p>
                </template>
            </template>
        </template>
    </div>
</template>
