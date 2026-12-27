<script setup lang="ts">
import { ref, useId } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import FoldChevron from "@components/list/FoldChevron.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { EarlierInstallListItemData } from "@generated/types/projects";
import EarlierInstallParts from "./EarlierInstallParts.vue";

/**
 * All an earlier install left, on one row that opens to its folders. Delete lies over the room the row leaves for it.
 */

// ----------[ Setup ]----------

defineProps<{
    install: EarlierInstallListItemData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const PARTS_ID = useId();

// ----------[ Methods ]----------

function turn(): void {
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <div class="relative" :data-earlier-install="install.key">
        <BaseButton
            class="block w-full rounded-field outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset"
            :aria-expanded="isOpen"
            :aria-controls="PARTS_ID"
            @click="turn"
        >
            <ListItem variant="two" opens static>
                <template #lead><ListItemIcon :name="install.icon!" /></template>
                <template #title>{{ install.label }}</template>
                <template #subline>{{ install.line }}</template>
                <template #trail>
                    <FoldChevron :is-open="isOpen" />
                    <span class="w-16 flex-none pointer-coarse:w-18"></span>
                </template>
            </ListItem>
        </BaseButton>
        <span class="absolute top-1/2 right-2 -translate-y-1/2">
            <PageActionButton :action="install.deletion" data-delete-install />
        </span>
    </div>
    <template v-if="isOpen"><EarlierInstallParts :id="PARTS_ID" :parts="install.parts" /></template>
</template>
