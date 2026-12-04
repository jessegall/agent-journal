<script setup lang="ts">
import type { DockCardEnvelope } from "@shared/dockCards";
import IconButton from "@components/button/IconButton.vue";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";
import Icon from "@components/icon/Icon.vue";
import HeaderBar from "@components/layout/HeaderBar.vue";
import HeaderDetails from "./HeaderDetails.vue";
import IconStatusMark from "@components/icon/IconStatusMark.vue";
import { hasContent, iconStatusOf } from "../../../recordPanel";
import RecordCard from "./RecordCard.vue";

/**
 * The record a chat line names, open over the page on a light backdrop that closes it: its card's header bar with its
 * state and close button, and its parts, such as a running sequence's steps. The actions slot holds what its owner
 * adds, such as Edit steps.
 */
defineProps<{ card: DockCardEnvelope }>();

const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <DialogRoot :open="true" placement="top-64" @close="emit('close')">
        <Scrim strength="light" @close="emit('close')" />
        <DialogPanel size="sm" :label="card.accessibleName" :header="false" class="mx-4" data-record-panel>
            <HeaderBar :title="card.header.title" density="card">
                <template #icon="{ size }">
                    <Icon :name="card.header.icon" :size="size" />
                </template>
                <template v-if="card.header.state" #status>
                    <IconStatusMark :status="iconStatusOf(card.header.state)" :label="card.header.state.text" />
                </template>
                <template #end>
                    <template v-if="card.header.details.length > 0">
                        <HeaderDetails :header="card.header" :path="`${card.placementId}/header`" />
                    </template>
                    <slot name="actions" />
                    <IconButton icon="close" :label="`Close ${card.header.title}`" size="sm" @click="emit('close')" />
                </template>
            </HeaderBar>
            <template v-if="hasContent(card)">
                <div class="overflow-y-auto">
                    <RecordCard :card="card" />
                </div>
            </template>
        </DialogPanel>
    </DialogRoot>
</template>
