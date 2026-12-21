<script setup lang="ts">
import JsonTree from "@components/display/JsonTree.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import WebPageList from "./WebPageList.vue";
import { translate } from "@shared/translate";
import type { MarkDialogData } from "@generated/types/chat";
import { useShownPaths } from "@shared/shownPath";

/**
 * What a chat mark without content of its own says: its facts, the pages its tool found, and what the
 * tool was given and answered.
 */

// ----------[ Setup ]----------

defineProps<{
    content: MarkDialogData;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <FactList compact class="px-4 py-3">
        <template v-for="(fact, index) in content.facts" :key="index">
            <FactItem :term="fact.label" data-chat-mark-detail>{{ shown(fact.value) }}</FactItem>
        </template>
    </FactList>
    <template v-if="content.webPages.length > 0">
        <WebPageList class="px-4 pb-4" :pages="content.webPages" />
    </template>
    <template v-if="content.input">
        <div class="flex flex-col gap-2.5 px-4 pb-4" data-chat-mark-payload>
            <JsonTree :heading="translate('chat.frontend.list.mark_facts.input')" :text="content.input" />
            <template v-if="content.output">
                <JsonTree :heading="translate('chat.frontend.list.mark_facts.output')" :text="content.output" />
            </template>
        </div>
    </template>
</template>
