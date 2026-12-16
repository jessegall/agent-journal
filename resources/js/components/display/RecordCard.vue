<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import { pageComponent } from "@layouts/pageComponents";
import type { RecordCardData } from "@/generated/types/core";

/**
 * The card of a record: what it is called, its status and its title, with the part its domain draws under it. `changed`
 * says that the part changed the record, so what shows the card reads it again. Its body and dots open its record's
 * menu, which closes when the record changes. A place that shows the card puts its own buttons in `controls`.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
    isFolded?: boolean;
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
            <Icon :name="card.icon" :size="14" />
            <Link :href="card.href" class="hover:text-text-2" data-record-card-link>{{ card.label }}</Link>
            <StateBadge class="ml-auto pl-4" v-bind="card.badge" />
            <template v-if="card.contextMenu">
                <ItemMenuButton :mark="cardTarget.mark" :subject="card.label" />
            </template>
            <slot name="controls" />
        </p>
        <p class="text-body font-medium text-text">
            <Link :href="card.href" class="hover:underline" data-record-card-title>{{ card.title }}</Link>
        </p>
        <template v-if="card.body && !isFolded">
            <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
        </template>
    </article>
</template>
