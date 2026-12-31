<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from "vue";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import PanelContent from "@components/panel/PanelContent.vue";
import { providePanelListPlace, type PanelListPlace } from "@shared/panelListPlace";
import { provideRecordPageVisit } from "@shared/recordPageVisit";
import { usePanelVisit } from "@shared/usePanelVisit";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it, each at its own address, and a splitter between the two. A page
 * with none open is drawn alone, and so is a panel in the page's place. The panel slides in and out the moment it is
 * asked for, with a spinner until its content is there, and the page gives and takes its room in the same step. Its first
 * width is a number of pixels or a share of the page, such as "50%"; the width the viewer dragged it to wins. A hidden panel
 * stays as it is, out of sight.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        panel: PagePanelData;
        namedPages?: ChildScreenTabData[];
        otherPages?: string[];
        isPanelAlone?: boolean;
        isPanelHidden?: boolean;
        width?: number | `${number}%`;
    }>(),
    {
        namedPages: () => [],
        otherPages: () => [],
        width: 460,
    },
);

defineSlots<{
    default?: (props: { panel: PagePanelData }) => unknown;
    panel?: () => unknown;
    panelActions?: () => unknown;
}>();

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const isMoving = ref(false);

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, null);

const { shownPanel, isLoading, hasFailed, recordPageVisit, tryAgain, close } = usePanelVisit(
    () => props.panel,
    () => props.namedPages,
    () => props.otherPages,
);

// ----------[ Computed ]----------

const isOpen = computed(() => shownPanel.value.openKey !== undefined);
const isBesidePanel = computed(() => isOpen.value && !props.isPanelAlone);

const firstPageShare = computed(() =>
    typeof props.width === "string" ? 1 - Number.parseFloat(props.width) / 100 : null,
);

const widthBesidePanel = computed(() => {
    const pageShare = share.value ?? firstPageShare.value;

    return pageShare === null ? `calc(100cqw - ${props.width}px)` : `calc(100cqw * ${pageShare})`;
});

const pageWidth = computed(() => (isBesidePanel.value ? widthBesidePanel.value : "100cqw"));

const dragged = computed({
    get: () => share.value ?? shareOfFirstWidth(),
    set: (changed: number) => (share.value = changed),
});

// ----------[ Watchers ]----------

watch(isBesidePanel, () => (isMoving.value = true), { flush: "pre" });

// ----------[ Lifecycle ]----------

provideRecordPageVisit({ visit: recordPageVisit, tryAgain });
providePanelListPlace(placeOfOpenPage);

// ----------[ Methods ]----------

function placeOfOpenPage(): PanelListPlace {
    const { openKey = "", tabs } = props.panel;
    const address = tabs.find((tab) => tab.key === openKey)?.href ?? openKey;

    return { name: openKey, address, valueName: (value) => value };
}

function endMove(): void {
    isMoving.value = false;
}

function shareOfFirstWidth(): number {
    if (typeof props.width === "string") return firstPageShare.value!;

    return 1 - props.width / (frame.value?.clientWidth ?? 2 * props.width);
}
</script>

<template>
    <div ref="frame" class="@container/beside relative flex h-full min-h-0 flex-1 overflow-clip">
        <div
            class="min-h-0 min-w-0 flex-col @max-3xl/beside:basis-full!"
            :class="[
                isPanelAlone ? 'hidden' : 'flex',
                isMoving &&
                    'transition-[flex-basis] duration-(--duration-view) ease-in-out motion-reduce:transition-none',
            ]"
            :style="{ flex: `0 0 ${isPanelHidden ? '100%' : pageWidth}` }"
            data-page-panel-page
        >
            <slot :panel="shownPanel" />
        </div>
        <template v-if="isBesidePanel && !isMoving && !isPanelHidden">
            <Splitter
                v-model="dragged"
                axis="x"
                class="@max-3xl/beside:hidden"
                :span="frame?.clientWidth ?? 1000"
                :aria-label="panel.widthLabel"
            />
        </template>
        <Transition
            enter-active-class="panel-slide"
            enter-from-class="panel-away"
            leave-active-class="panel-slide"
            leave-to-class="panel-away"
            @after-enter="endMove"
            @after-leave="endMove"
        >
            <BesidePanel
                v-if="isOpen"
                :label="panel.label"
                :style="{ '--panel-width': `calc(100cqw - ${widthBesidePanel})` }"
                :class="{ 'hidden!': isPanelHidden }"
                data-page-panel
                @close="close"
            >
                <PanelContent
                    :panel="shownPanel"
                    :is-loading="isLoading"
                    :has-failed="hasFailed"
                    @close="close"
                    @try-again="tryAgain"
                >
                    <template #actions><slot name="panelActions" /></template>
                    <slot name="panel" />
                </PanelContent>
            </BesidePanel>
        </Transition>
    </div>
</template>

<style>
.panel-slide {
    transition: translate var(--duration-view) var(--ease-in-out);
}

.panel-away {
    translate: 100%;
}

/* Beside the page it takes the room the page gives, so their edges move as one, and its content has its own width at once. */
@container beside (width >= 48rem) {
    .panel-away {
        translate: none;
    }

    .panel-slide {
        overflow: clip;
    }

    .panel-slide > * {
        width: var(--panel-width);
    }
}
</style>
