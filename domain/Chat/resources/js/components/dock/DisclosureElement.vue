<script setup lang="ts">
import NativeDisclosure from "@components/layout/NativeDisclosure.vue";
import type { DisclosureNode } from "@generated/types/chat";
import DockElement from "./DockElement.vue";
import { useDockFolds } from "../../dock/dockFolds";

/**
 * An expandable heading over its body, open or shut as the source declared until the user folds it; the user's own
 * fold is kept by the card's path, so a refresh keeps it.
 */
const props = defineProps<{ node: DisclosureNode; path: string }>();
const { folds, fold } = useDockFolds();

function toggled(open: boolean): void {
    fold(props.path, open);
}
</script>

<template>
    <NativeDisclosure :open="folds[path] ?? node.initial === 'open'" @update:open="toggled">
        <template #summary><span class="font-medium">
            {{ node.title }}
        </span></template>
        <div class="mt-1 flex flex-col gap-1 pl-3">
            <template v-for="child in node.children" :key="child.key">
                <DockElement :node="child" :path="`${path}/${child.key}`" />
            </template>
        </div>
    </NativeDisclosure>
</template>
