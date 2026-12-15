<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import PanelTitle from "@components/layout/PanelTitle.vue";
import ScriptStoreItem from "./ScriptStoreItem.vue";
import type { ScriptStorePanelData } from "@generated/types/scripts";

/**
 * The editor's Store tab: each value the script keeps, whose it is and when it changed, Clear store, and a Clear of
 * its own for each shared value; both ask first, through the page's actions.
 */

// ----------[ Setup ]----------

defineProps<{
    store: ScriptStorePanelData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-script-store>
        <PanelTitle :title="store.title" />
        <template v-if="store.items.length > 0">
            <ScriptStoreItem :store="store" />
        </template>
        <template v-else>
            <p class="flex-1 p-4 text-small text-text-2" data-script-store-empty>{{ store.emptyLine }}</p>
        </template>
        <CaptionBar caption="" edge="bottom">
            <PageActionButton :action="store.clear" data-script-store-clear />
        </CaptionBar>
    </section>
</template>
