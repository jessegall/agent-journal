<script setup lang="ts">
import { computed } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import type { CopyTextMenuActionData, MenuItemData, PageMenuActionData } from "@/generated/types/core";
import { useCopy } from "@shared/useCopy";

/**
 * One item of a menu the server sends: its icon, its label with an ellipsis when it asks a question first, its shortcut
 * and the danger colour. A disabled item stays reachable, shows its reason and does nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: MenuItemData;
    aligned: boolean;
}>();

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const page = computed(() =>
    props.item.action?.type === "page" ? (props.item.action as PageMenuActionData).page : null,
);

const copiedText = computed(() =>
    props.item.action?.type === "copy-text" ? (props.item.action as CopyTextMenuActionData).text : null,
);

const label = computed(() => (page.value?.confirm ? `${props.item.label}…` : props.item.label));

const shownCase = computed(() => {
    if (props.item.disabledReason) return "disabled";
    if (page.value !== null) return "page";

    return copiedText.value !== null ? "copy" : "none";
});

const hasLeading = computed(() => props.aligned || props.item.icon !== null);
</script>

<template>
    <SwitchCase :value="shownCase">
        <template #disabled>
            <MenuItem aria-disabled="true" data-disabled-reason :danger="item.dangerous">
                <template v-if="hasLeading" #leading>
                    <MenuItemIcon :icon="item.icon" />
                </template>
                {{ label }}
                <MenuItemSub>{{ item.disabledReason }}</MenuItemSub>
            </MenuItem>
        </template>
        <template #page>
            <PageActionMenuItem :action="page!" :danger="item.dangerous">
                <template v-if="hasLeading" #leading>
                    <MenuItemIcon :icon="item.icon" />
                </template>
                {{ label }}
                <template v-if="item.shortcut" #trailing>
                    <KeyboardKey variant="bare">{{ item.shortcut }}</KeyboardKey>
                </template>
            </PageActionMenuItem>
        </template>
        <template #copy>
            <MenuItem :danger="item.dangerous" @click="copy(copiedText!)">
                <template v-if="hasLeading" #leading>
                    <MenuItemIcon :icon="item.icon" />
                </template>
                {{ label }}
            </MenuItem>
        </template>
    </SwitchCase>
</template>
