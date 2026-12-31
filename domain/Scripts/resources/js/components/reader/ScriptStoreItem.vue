<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ScriptStorePanelData } from "@generated/types/scripts";

/**
 * The line of one value a script keeps, with a Clear for a shared value.
 */

// ----------[ Setup ]----------

defineProps<{
    store: ScriptStorePanelData;
}>();
</script>

<template>
    <ul class="min-h-0 flex-1 overflow-y-auto" scroll-region>
        <template v-for="item in store.items" :key="item.key">
            <li class="flex items-center gap-3 border-b border-line px-4 py-2 text-small" data-script-store-item>
                <span class="min-w-0 flex-1 truncate font-semibold">{{ item.name }}</span>
                <span class="text-text-2">{{ item.owner }}</span>
                <span class="font-mono">{{ item.value }}</span>
                <span class="text-text-3">{{ item.changed }}</span>
                <template v-if="item.clear">
                    <PageActionButton :action="item.clear" />
                </template>
            </li>
        </template>
    </ul>
</template>
