<script setup lang="ts">
import type { DockCardEnvelope } from "@generated/types/chat";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import { dateTime } from "@shared/format";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";
import Icon from "@components/icon/Icon.vue";
import HeaderBar from "@components/layout/HeaderBar.vue";
import TitleValue from "./TitleValue.vue";
import StateIcon from "./StateIcon.vue";
import HeaderDetails from "./HeaderDetails.vue";
import IconStatusMark from "@components/icon/IconStatusMark.vue";
import { hasContent, iconStatusOf } from "../../../recordPanel";
import RecordCard from "./RecordCard.vue";
import { ref } from "vue";

/**
 * The record a chat line names, open over the page on a light backdrop that closes it: its card's header bar with its
 * state and close button, and its parts, such as a running sequence's steps. The actions slot holds what its owner
 * adds, such as Edit steps.
 */
defineProps<{ card: DockCardEnvelope; at?: string; by?: string | null }>();

const emit = defineEmits<{ close: [] }>();

// The panel fades in while rising a little, and fades out sinking back before its owner removes it.
const isShown = ref(true);

function close(): void {
    isShown.value = false;
}
</script>

<template>
    <DialogRoot :open="true" @close="close">
        <Transition appear name="record-panel" :duration="{ enter: 180, leave: 140 }" @after-leave="emit('close')">
            <div v-if="isShown" class="contents">
                <Scrim strength="light" @close="close" />
                <DialogPanel size="sm" :label="card.accessibleName" :header="false" class="mx-4" data-record-panel>
                    <HeaderBar :title="card.header.title" density="card">
                        <template v-if="card.header.value" #title-end>
                            <TitleValue :value="card.header.value" />
                        </template>
                        <template #icon="{ size }">
                            <Icon :name="card.header.icon" :size="size" />
                        </template>
                        <template v-if="card.header.state" #status>
                            <IconStatusMark :status="iconStatusOf(card.header.state)" :label="card.header.state.text" />
                        </template>
                        <template #end>
                            <slot name="actions" />
                            <IconButton icon="close" :label="`Close ${card.header.title}`" size="sm" @click="close" />
                        </template>
                    </HeaderBar>
                    <template v-if="at">
                        <div
                            class="flex items-center gap-1.5 border-b border-line bg-bg-2 px-4 py-1.5 text-small text-text-3"
                            data-record-facts
                        >
                            <Icon name="clock" :size="13" />
                            <time :datetime="at">{{ dateTime(at) }}</time>
                            <template v-if="by">
                                <span aria-hidden="true">•</span>
                                <span>{{ by }}</span>
                            </template>
                            <template v-if="card.header.state">
                                <span class="ml-auto">
                                    <StateIcon
                                        :status="iconStatusOf(card.header.state)"
                                        :label="card.header.state.text"
                                    />
                                </span>
                            </template>
                        </div>
                    </template>
                    <template v-if="hasContent(card)">
                        <div class="overflow-y-auto">
                            <RecordCard :card="card" />
                        </div>
                    </template>
                    <template v-if="card.header.details.length > 0 || card.open">
                        <footer
                            class="flex items-center justify-end gap-3 border-t border-line px-4 py-2"
                            data-record-footer
                        >
                            <template v-if="card.header.details.length > 0">
                                <HeaderDetails :header="card.header" :path="`${card.entryId}/header`" />
                            </template>
                            <template v-if="card.open">
                                <Button variant="word" :href="card.open.href" data-record-inspect>
                                    Inspect
                                    <Icon name="arrow" :size="13" />
                                </Button>
                            </template>
                        </footer>
                    </template>
                </DialogPanel>
            </div>
        </Transition>
    </DialogRoot>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .record-panel-enter-active :deep([data-scrim]),
    .record-panel-enter-active [data-record-panel] {
        transition:
            opacity 180ms ease-out,
            transform 180ms ease-out;
    }

    .record-panel-leave-active :deep([data-scrim]),
    .record-panel-leave-active [data-record-panel] {
        transition:
            opacity 140ms ease-in,
            transform 140ms ease-in;
    }

    .record-panel-enter-from :deep([data-scrim]),
    .record-panel-leave-to :deep([data-scrim]) {
        opacity: 0;
    }

    .record-panel-enter-from [data-record-panel],
    .record-panel-leave-to [data-record-panel] {
        opacity: 0;
        transform: translateY(8px);
    }
}
</style>
