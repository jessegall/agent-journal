<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { DockItemData } from "@generated/types/chat";
import DockedCard from "./DockedCard.vue";

/**
 * The cards that are done, together on one line such as "3 finished", which opens to show each of them.
 */

// ----------[ Setup ]----------

defineProps<{
    items: DockItemData[];
    openLabel: string;
}>();

const emit = defineEmits<{
    closed: [];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <div data-dock-finished>
        <BaseButton
            class="flex h-10 w-full cursor-pointer items-center gap-2.5 px-3 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :aria-expanded="isOpen"
            data-dock-finished-toggle
            @click="isOpen = !isOpen"
        >
            <Icon name="tick" size="md" />
            <span class="min-w-0 flex-1 truncate">
                {{ translate("chat.frontend.dock.finished", { count: items.length }) }}
            </span>
            <Icon :name="isOpen ? 'chevron-down' : 'chevron'" size="sm" />
        </BaseButton>
        <template v-if="isOpen">
            <div class="flex flex-col divide-y divide-line border-t border-line">
                <template v-for="item in items" :key="item.key">
                    <DockedCard :item="item" :open-label="openLabel" @closed="emit('closed')" />
                </template>
            </div>
        </template>
    </div>
</template>
