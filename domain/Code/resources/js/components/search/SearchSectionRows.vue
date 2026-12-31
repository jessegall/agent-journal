<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import SpotlightItem from "@components/shell/SpotlightItem.vue";
import { translate } from "@shared/translate";
import type { SearchSection } from "./searchRows";

/**
 * One section of the search window: its title, its rows and how many more there are, at the title or under the rows.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SearchSection;
    listId: string;
    from: number;
    activeId: string | null;
}>();

const emit = defineEmits<{
    more: [];
    hover: [id: string];
}>();
</script>

<template>
    <template v-if="section.title">
        <div class="flex justify-between px-3 pt-2 pb-1 text-small text-text-3" role="presentation">
            <span>{{ section.title }}</span>
            <template v-if="section.more > 0">
                <BaseButton class="cursor-pointer hover:text-text" data-search-more @click="emit('more')">
                    {{ translate("code.frontend.search.more", { count: section.more }) }}
                </BaseButton>
            </template>
        </div>
    </template>
    <SpotlightItem
        v-for="(row, index) in section.rows"
        :id="`${listId}-${from + index}`"
        :key="`${row.path ?? row.name}:${row.line ?? 0}`"
        :name="row.name"
        typed=""
        :parts="row.parts"
        :detail="row.detail"
        :icon="row.icon"
        :keys="row.keys"
        :place="row.place"
        :is-code="row.isCode"
        :is-active="`${listId}-${from + index}` === activeId"
        @choose="row.choose()"
        @hover="emit('hover', `${listId}-${from + index}`)"
    />
    <template v-if="section.more > 0 && !section.title">
        <BaseButton
            class="cursor-pointer px-10 py-2 text-left text-small text-text-3 hover:text-text"
            data-search-more
            @click="emit('more')"
        >
            {{ translate("code.frontend.search.more", { count: section.more }) }}
        </BaseButton>
    </template>
</template>
