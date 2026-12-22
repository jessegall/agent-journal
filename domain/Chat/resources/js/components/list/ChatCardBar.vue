<script setup lang="ts">
import { computed } from "vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import type { RecordCardData } from "@generated/types/chat";
import CollapsibleRecordCard from "../display/CollapsibleRecordCard.vue";
import { isDone } from "../../composables/useCardPlaces";
import { useOutputReload } from "../../composables/useOutputReload";

/**
 * The place of a card in the chat, which holds the card as one bar that opens to its body. While the card shows elsewhere
 * the place is an empty frame of the same height, so nothing around it moves. A card that is done has no frame.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entryId: string;
    card: RecordCardData;
    isEmpty: boolean;
}>();

const isOpen = defineModel<boolean>("open", { required: true });

// ----------[ Composables ]----------

const cardTarget = useMenuTarget(() => ({
    ...splitMark(props.card.contextMenu?.mark ?? ""),
    version: `${props.card.status}:${props.card.badge.label}`,
}));

useOutputReload(() => isOpen.value && !props.isEmpty && props.card.value?.isCounting === true);

// ----------[ Computed ]----------

const frame = computed(() => {
    if (props.isEmpty) return "border-line";
    if (isDone(props.card) && !isOpen.value) return "border-transparent [--card-ground:var(--bg)]";

    return "border-border-2 bg-bg-2";
});
</script>

<template>
    <div
        class="min-h-9.5 overflow-clip rounded-[10px] border @max-[480px]:min-h-11.5"
        :class="[frame, isEmpty && isOpen && 'h-57 @max-[480px]:h-59']"
        :data-card-place="entryId"
        :data-context-menu="isEmpty ? undefined : cardTarget.mark"
    >
        <Transition name="card-return">
            <CollapsibleRecordCard v-if="!isEmpty" v-model:open="isOpen" :card="card">
                <template #controls>
                    <ItemMenuButton class="@max-[480px]:size-10" :mark="cardTarget.mark" :subject="card.title" square />
                </template>
            </CollapsibleRecordCard>
        </Transition>
    </div>
</template>

<style>
.card-return-enter-active {
    animation: card-return var(--duration-pop) var(--ease-journal);
}

.card-return-leave-active {
    display: none;
}

@keyframes card-return {
    from {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .card-return-enter-active {
        animation: none;
    }
}
</style>
