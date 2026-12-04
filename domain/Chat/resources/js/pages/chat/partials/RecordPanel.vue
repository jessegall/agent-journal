<script setup lang="ts">
import type { DockCardEnvelope } from "@shared/dockCards";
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

/**
 * The record a chat line names, open over the page on a light backdrop that closes it: its card's header bar with its
 * state and close button, and its parts, such as a running sequence's steps. The actions slot holds what its owner
 * adds, such as Edit steps.
 */
defineProps<{ card: DockCardEnvelope; at?: string; by?: string | null }>();

const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <DialogRoot :open="true" placement="top-64" @close="emit('close')">
        <Scrim strength="light" @close="emit('close')" />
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
                    <IconButton icon="close" :label="`Close ${card.header.title}`" size="sm" @click="emit('close')" />
                </template>
            </HeaderBar>
            <template v-if="at">
                <div class="flex items-center gap-1.5 border-b border-line bg-bg-2 px-4 py-1.5 text-small text-text-3" data-record-facts>
                    <Icon name="clock" :size="13" />
                    <time :datetime="at">{{ dateTime(at) }}</time>
                    <template v-if="by">
                        <span aria-hidden="true">•</span>
                        <span>{{ by }}</span>
                    </template>
                    <template v-if="card.header.state">
                        <span class="ml-auto">
                            <StateIcon :status="iconStatusOf(card.header.state)" :label="card.header.state.text" />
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
                <footer class="flex items-center justify-end gap-3 border-t border-line px-4 py-2" data-record-footer>
                    <template v-if="card.header.details.length > 0">
                        <HeaderDetails :header="card.header" :path="`${card.placementId}/header`" />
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
    </DialogRoot>
</template>
