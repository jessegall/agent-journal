<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import ScriptStoreItem from "./ScriptStoreItem.vue";
import type { PageActionData } from "@generated/types/core";
import type { ScriptStorePanelData } from "@generated/types/scripts";

/**
 * The editor's Store tab: each value the script keeps, whose it is and when it changed, Clear store, and a Clear of
 * its own for each shared value; both ask first, through the page's actions.
 */

// ----------[ Setup ]----------

defineProps<{
    store: ScriptStorePanelData;
    clearStore: PageActionData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-script-store>
        <template v-if="store.items.length > 0">
            <ScriptStoreItem :store="store" />
        </template>
        <template v-else>
            <p class="flex-1 p-4 text-small text-text-2" data-script-store-empty>{{ store.emptyLine }}</p>
        </template>
        <template v-if="store.moreLine">
            <p class="px-4 pb-3 text-small text-text-3" data-script-store-more>{{ store.moreLine }}</p>
        </template>
        <CaptionBar caption="" edge="bottom">
            <PageActionButton :action="clearStore" data-script-store-clear />
        </CaptionBar>
    </section>
</template>
