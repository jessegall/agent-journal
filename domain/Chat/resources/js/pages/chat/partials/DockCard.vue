<script setup lang="ts">
import DockedCard from "./DockedCard.vue";
import type { DockCardEnvelope } from "@generated/types/chat";
import { startHanding } from "../../../composables/useHandOver";
import HeaderDetails from "./HeaderDetails.vue";
import IconStatusMark from "@components/icon/IconStatusMark.vue";
import { visitLink } from "../../../dockLinks";
import { hasContent, iconStatusOf } from "../../../recordPanel";
import RecordCard from "./RecordCard.vue";

/**
 * One docked card on the library's DockedCard: its owner's header and parts, with Open when its owner gives a page to
 * open and Undock. Any card can be dragged onto an agent to hand it over.
 */
const props = withDefaults(defineProps<{ card: DockCardEnvelope; isFloating?: boolean }>(), { isFloating: false });

const emit = defineEmits<{ undock: []; popOut: []; dockBack: [] }>();

function hand(event: DragEvent): void {
    const source = props.card.source;
    startHanding(event, {
        title: props.card.accessibleName,
        reference: props.card.open?.href ?? `${source.type} ${source.id}`,
    });
}

function open(): void {
    visitLink(props.card.open);
}
</script>

<template>
    <DockedCard
        :title="card.header.title"
        :value="card.header.value"
        :icon="card.header.icon"
        :can-open="card.open !== null"
        :is-floating="isFloating"
        :draggable="isFloating ? undefined : 'true'"
        @dragstart="hand"
        @open="open"
        @undock="emit('undock')"
        @pop-out="emit('popOut')"
        @dock-back="emit('dockBack')"
    >
        <template v-if="card.header.details.length > 0" #details>
            <HeaderDetails :header="card.header" :path="`${card.entryId}/header`" />
        </template>
        <template v-if="card.header.state" #state>
            <IconStatusMark :status="iconStatusOf(card.header.state)" :label="card.header.state.text" />
        </template>
        <template v-if="hasContent(card)" #default>
            <RecordCard :card="card" />
        </template>
    </DockedCard>
</template>
