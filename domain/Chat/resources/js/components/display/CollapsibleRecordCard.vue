<script setup lang="ts">
import { computed, provide } from "vue";
import FoldingCard from "@components/display/FoldingCard.vue";
import TextLink from "@components/text/TextLink.vue";
import { pageComponent } from "@layouts/pageComponents";
import { recordCardOpenKey } from "@shared/recordCardOpen";
import { useCardAction } from "../../chatWriting";
import type { RecordCardData } from "@generated/types/chat";
import RecordCardValue from "./RecordCardValue.vue";

/**
 * A record's card in the chat, which folds to one line: its icon with its state, its kind, its title, which opens the
 * record, who made it, one value and what can be done at once, with its body under it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
    isInWindow?: boolean;
}>();

defineEmits<{
    changed: [];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

// ----------[ Composables ]----------

const action = useCardAction(() => props.card);

// ----------[ Computed ]----------

const isDone = computed(() => props.card.status === "ended" && props.card.iconStatus !== "failed");
const isWaiting = computed(() => props.card.value?.isWaitingForViewer === true);
const spokenState = computed(() => (isWaiting.value ? props.card.value?.text : props.card.badge.label));

// ----------[ Lifecycle ]----------

provide(recordCardOpenKey, isOpen);
</script>

<template>
    <FoldingCard
        v-model:open="isOpen"
        :label="card.label"
        :title="card.title"
        :href="card.href"
        :icon="card.icon"
        :icon-status="card.iconStatus"
        :is-always-marked="card.standsInChat"
        :state="card.badge"
        :spoken-state="spokenState"
        :is-quiet="isDone"
        :action="action"
        :has-body="Boolean(card.body)"
        :is-in-window="isInWindow"
    >
        <template #author>
            <template v-if="card.author">
                <TextLink
                    :href="card.author.href"
                    :title="card.author.label"
                    variant="quiet"
                    class="relative min-w-0 max-w-[40%] truncate"
                >
                    {{ card.author.label }}
                </TextLink>
            </template>
        </template>
        <template #value>
            <template v-if="card.value">
                <RecordCardValue
                    class="pointer-events-none"
                    :value="card.value"
                    :class="isWaiting && '@max-[480px]:hidden'"
                />
            </template>
        </template>
        <template #controls><slot name="controls" /></template>
        <template v-if="card.body">
            <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
        </template>
    </FoldingCard>
</template>
