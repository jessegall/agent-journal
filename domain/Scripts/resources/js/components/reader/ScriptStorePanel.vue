<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import ScriptStoreItem from "./ScriptStoreItem.vue";
import type { ScriptStorePanelData } from "@generated/types/scripts";

/**
 * The editor's Store tab: each value the script keeps, whose it is and when it changed, Clear store, which asks first,
 * and a Clear of its own for each shared value.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    store: ScriptStorePanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isAsking = ref(false);
const isClearing = ref(false);

// ----------[ Methods ]----------

function clear(href: string): void {
    isClearing.value = true;
    router.post(
        href,
        {},
        {
            only: ["store"],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                isClearing.value = false;
                isAsking.value = false;
            },
        },
    );
}

function clearStore(): void {
    clear(props.store.clearHref);
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-script-store>
        <header class="border-b border-line px-4 py-3">
            <h3 class="truncate text-body font-semibold">{{ store.title }}</h3>
        </header>
        <template v-if="store.items.length > 0">
            <ScriptStoreItem :store="store" @clear="clear" />
        </template>
        <template v-else>
            <p class="flex-1 p-4 text-small text-text-2" data-script-store-empty>{{ store.emptyLine }}</p>
        </template>
        <CaptionBar caption="" edge="bottom">
            <SecondaryButton size="small" data-script-store-clear @click="isAsking = true">
                {{ store.clearLabel }}
            </SecondaryButton>
        </CaptionBar>
        <AlertDialog :open="isAsking" :title="store.clearQuestion" @close="isAsking = false">
            <template #footer>
                <GhostButton @click="isAsking = false">{{ store.cancelLabel }}</GhostButton>
                <DangerButton :pending="isClearing" @click="clearStore">{{ store.clearLabel }}</DangerButton>
            </template>
        </AlertDialog>
    </section>
</template>
