<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import RecordCardIcon from "@components/display/RecordCardIcon.vue";
import RecordCardValue from "@components/display/RecordCardValue.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import { pageComponent } from "@layouts/pageComponents";
import type { RecordCardData } from "@/generated/types/core";

/**
 * The card of a record: its icon with its state as a mark, what it is called, its one value and its title, with the
 * part its domain draws under it. `changed` says that the part changed the record, so what shows the card reads it
 * again. Its body and dots open its record's menu, which closes when the record changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
}>();

defineEmits<{
    changed: [];
}>();

// ----------[ Composables ]----------

const cardTarget = useMenuTarget(() => ({
    ...splitMark(props.card.contextMenu ?? ""),
    version: `${props.card.status}:${props.card.badge.label}`,
}));
</script>

<template>
    <article
        class="flex flex-col gap-2 self-start rounded-field border border-line bg-bg-2 p-3"
        :data-context-menu="card.contextMenu ? cardTarget.mark : undefined"
        data-record-card
    >
        <p class="flex items-center gap-1.5 text-small text-text-3">
            <RecordCardIcon :card="card" />
            <Link :href="card.href" class="truncate hover:text-text-2" data-record-card-link>{{ card.label }}</Link>
            <span class="ml-auto pl-4" />
            <template v-if="card.value">
                <RecordCardValue :value="card.value" />
            </template>
            <template v-if="card.contextMenu">
                <ItemMenuButton :mark="cardTarget.mark" :subject="card.label" />
            </template>
        </p>
        <p class="text-body font-medium text-text">
            <Link :href="card.href" class="hover:underline" data-record-card-title>{{ card.title }}</Link>
        </p>
        <template v-if="card.body">
            <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
        </template>
    </article>
</template>
