<script setup lang="ts">
import { ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { DockItemData } from "@generated/types/chat";
import type { PageActionData } from "@generated/types/core";
import DoneCardsToggle from "../display/DoneCardsToggle.vue";
import DockedCard from "./DockedCard.vue";
import DockFold from "./DockFold.vue";
import DockFoldList from "./DockFoldList.vue";

/**
 * The cards that are done, together on one line such as "2 finished", which opens to show each of them folded and to
 * close them all.
 */

// ----------[ Setup ]----------

defineProps<{
    items: DockItemData[];
    closeAll: PageActionData | null;
}>();

const emit = defineEmits<{
    opened: [key: string];
    leaving: [element: Element];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <div data-dock-finished>
        <div class="flex items-center pr-2">
            <DoneCardsToggle v-model:open="isOpen" class="h-8 flex-1" :count="items.length" />
            <template v-if="isOpen && closeAll">
                <PageActionButton class="@max-[480px]:h-8" :action="closeAll" data-dock-close-finished />
            </template>
        </div>
        <DockFold :is-shown="isOpen" @leaving="emit('leaving', $event)">
            <DockFoldList class="border-t border-line" :items="items" @leaving="emit('leaving', $event)">
                <template #default="{ item }">
                    <DockedCard :item="item" starts-folded @opened="emit('opened', item.key)" />
                </template>
            </DockFoldList>
        </DockFold>
    </div>
</template>
