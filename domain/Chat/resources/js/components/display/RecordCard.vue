<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import TextLink from "@components/text/TextLink.vue";
import RecordCardIcon from "./RecordCardIcon.vue";
import RecordCardValue from "./RecordCardValue.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import RecordCardTitle from "./RecordCardTitle.vue";
import { splitMark } from "@shared/menuTarget";
import { useMenuTarget } from "@shared/useContextMenu";
import { pageComponent } from "@layouts/pageComponents";
import { useCardAction } from "../../chatWriting";
import type { RecordCardData } from "@generated/types/chat";
import QuoteCardButton from "../conversation/QuoteCardButton.vue";

/**
 * The card of a record: its icon with its state as a mark, what it is called, its one value, what can be done at once and
 * its title, with the part its domain draws under it, which brings its own padding. `changed` says that the part changed the record, so what shows the card reads it
 * again. Its body and dots open its record's menu, which closes when the record changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
    quote?: string;
}>();

defineEmits<{
    changed: [];
}>();

// ----------[ Composables ]----------

const action = useCardAction(() => props.card);

const cardTarget = useMenuTarget(() => ({
    ...splitMark(props.card.contextMenu?.mark ?? ""),
    version: `${props.card.status}:${props.card.badge.label}`,
}));
</script>

<template>
    <article
        class="flex w-full min-w-0 flex-col overflow-hidden rounded-field border border-line bg-bg-2 wrap-anywhere"
        :data-context-menu="card.contextMenu ? cardTarget.mark : undefined"
        data-record-card
    >
        <p class="flex items-center gap-1.5 px-3 pt-3 text-small text-text-3">
            <RecordCardIcon :card="card" />
            <Link :href="card.href" class="truncate hover:text-text-2" data-record-card-link>{{ card.label }}</Link>
            <template v-if="card.author">
                <TextLink :href="card.author.href" variant="quiet" class="min-w-0 truncate">
                    {{ card.author.label }}
                </TextLink>
            </template>
            <span class="ml-auto pl-4" />
            <template v-if="card.value">
                <RecordCardValue :value="card.value" />
            </template>
            <template v-if="action">
                <PageActionButton :action="action" data-record-card-action />
            </template>
            <template v-if="quote"><QuoteCardButton :quote="quote" :subject="card.title" /></template>
            <template v-if="card.contextMenu">
                <ItemMenuButton :mark="cardTarget.mark" :subject="card.label" />
            </template>
        </p>
        <RecordCardTitle class="px-3 pt-2 pb-3" :href="card.href" :title="card.title" />
        <template v-if="card.body">
            <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
        </template>
    </article>
</template>
