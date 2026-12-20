<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import WebPageList from "./WebPageList.vue";
import type { MarkDialogData } from "@generated/types/chat";

/**
 * What a chat mark without content of its own says: its facts, and the pages its tool found.
 */

// ----------[ Setup ]----------

defineProps<{
    content: MarkDialogData;
}>();
</script>

<template>
    <FactList compact class="px-4 py-3">
        <template v-for="(fact, index) in content.facts" :key="index">
            <FactItem :term="fact.label" data-chat-mark-detail>{{ fact.value }}</FactItem>
        </template>
    </FactList>
    <template v-if="content.webPages.length > 0">
        <WebPageList class="px-4 pb-4" :pages="content.webPages" />
    </template>
</template>
