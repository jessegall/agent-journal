<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { DockItemData } from "@generated/types/chat";
import type { PageActionData } from "@generated/types/core";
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
            <BaseButton
                class="flex h-8 min-w-0 flex-1 cursor-pointer items-center gap-2 px-3 text-left text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus @max-[480px]:h-11"
                :aria-expanded="isOpen"
                data-dock-finished-toggle
                @click="isOpen = !isOpen"
            >
                <Icon
                    name="chevron"
                    :size="12"
                    class="shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :class="isOpen && 'rotate-90'"
                />
                <Icon name="tick" :size="16" />
                <span class="min-w-0 flex-1 truncate">
                    {{ translate("chat.frontend.dock.finished", { count: items.length }) }}
                </span>
            </BaseButton>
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
