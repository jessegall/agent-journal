<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import ScrollPane from "@components/layout/ScrollPane.vue";
import Popover from "@components/menu/Popover.vue";
import ViewPopover from "@components/menu/ViewPopover.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import type { ChildCardBadgeData, ChildCardData } from "@/generated/types/core";
import { pageComponent } from "@layouts/pageComponents";
import { providePanelListPlace } from "@shared/panelListPlace";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { translate } from "@shared/translate";
import { cardValueName, useCardContent } from "@shared/useCardContent";

/**
 * A button in the bar of a page that opens a floating card over it: its icon with a number, and a mark in its corner while
 * something in the card waits for the viewer. The card hangs under the right end of the bar, or comes up from the bottom of
 * a phone, and shows the component the card names with what is read as it opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ChildCardData;
    badge?: ChildCardBadgeData;
    content?: Record<string, unknown>;
}>();

const isOpen = defineModel<boolean>("open", { required: true });

const CARD_WIDTH = 400;
const EDGE = 8;
const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ State ]----------

const anchor = useTemplateRef<HTMLElement>("anchor");
const corner = ref<{ x: number; y: number }>();

// ----------[ Composables ]----------

const { hasFailed, read } = useCardContent(props.card.key, () => isOpen.value);

// ----------[ Computed ]----------

const count = computed(() => props.badge?.count ?? 0);
const needsViewer = computed(() => props.badge?.needsViewer === true);

const label = computed(() =>
    [
        props.card.label,
        count.value > 0 ? String(count.value) : "",
        needsViewer.value ? translate("core.frontend.layout.child_card_button.needs_you") : "",
    ]
        .filter(Boolean)
        .join(" · "),
);

// ----------[ Watchers ]----------

watch(isOpen, findCorner, { flush: "sync" });

// ----------[ Lifecycle ]----------

providePanelListPlace({
    name: props.card.key,
    address: props.card.href,
    valueName: (value) => cardValueName(props.card.key, value),
});

onMounted(findCorner);

// ----------[ Methods ]----------

function findCorner(): void {
    const bar = anchor.value?.closest("header")?.getBoundingClientRect();

    if (bar) corner.value = { x: bar.right - EDGE, y: bar.bottom };
}
</script>

<template>
    <span ref="anchor" class="flex flex-none" :data-child-card="card.key">
        <Popover
            v-model:open="isOpen"
            :label="card.label"
            :point="corner"
            align="right"
            :width="CARD_WIDTH"
            sheet-on-phone
        >
            <template #trigger>
                <BaseButton
                    class="relative inline-flex h-7 min-w-7 items-center justify-center gap-1.5 rounded-full text-field text-text-3 tabular-nums hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text pointer-coarse:before:absolute pointer-coarse:before:inset-x-0 pointer-coarse:before:-inset-y-2 pointer-coarse:before:content-['']"
                    :class="{ 'px-2': count > 0, 'max-[760px]:hidden': !card.staysOnPhone }"
                    :aria-label="label"
                    :title="label"
                    aria-haspopup="dialog"
                    :aria-expanded="isOpen"
                    data-child-card-button
                    @click="isOpen = !isOpen"
                >
                    <Icon :name="card.icon" :size="16" />
                    <template v-if="count > 0">
                        <span data-child-card-count>{{ count }}</span>
                    </template>
                    <template v-if="needsViewer">
                        <span class="absolute top-0 right-0 size-2 rounded-full bg-tone-warn" data-child-card-mark />
                    </template>
                </BaseButton>
            </template>
            <div class="flex max-h-[min(532px,80dvh)] flex-col" data-child-card-content>
                <PanelHeader :title="card.label" @close="isOpen = false">
                    <template v-if="VIEW_OPTIONS.length > 0" #menu>
                        <ViewPopover :options="VIEW_OPTIONS" />
                    </template>
                </PanelHeader>
                <PanelPage :is-loading="content === undefined" :has-failed="hasFailed" @try-again="read">
                    <ScrollPane>
                        <component :is="pageComponent(card.component)" v-bind="content" />
                    </ScrollPane>
                </PanelPage>
            </div>
        </Popover>
    </span>
</template>
