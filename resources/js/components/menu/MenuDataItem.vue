<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuDataSubmenu from "@components/menu/MenuDataSubmenu.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { linkOf } from "@/composables/usePageActions";
import { chosenStateOf } from "@shared/menuActions";
import type { MenuItemData, PageMenuActionData } from "@/generated/types/core";

/**
 * One item of a menu the server sends: its icon, its label with an ellipsis when it asks first, its shortcut and the
 * danger colour. A plain link goes to its address, choices open beside it or replace the list, any other action is
 * chosen; an action that is one of several choices shows as a radio; a disabled item shows its reason.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: MenuItemData;
    aligned: boolean;
    drillsDown: boolean;
}>();

const emit = defineEmits<{
    choose: [item: MenuItemData];
    drill: [item: MenuItemData];
}>();

// ----------[ Computed ]----------

const page = computed(() =>
    props.item.action?.type === "page" ? (props.item.action as PageMenuActionData).page : null,
);

const link = computed(() => (page.value === null ? undefined : linkOf(page.value)));
const label = computed(() => (page.value?.confirm ? `${props.item.label}…` : props.item.label));
const chosen = computed(() => chosenStateOf(props.item.action));
const hasLeading = computed(() => props.aligned || props.item.icon !== null);

const shownCase = computed(() => {
    if (props.item.disabledReason) return "disabled";
    if (props.item.action === null && props.item.items.length > 0) return props.drillsDown ? "drill" : "submenu";
    if (chosen.value !== null) return "choice";

    return link.value === undefined ? "chosen" : "link";
});
</script>

<template>
    <SwitchCase :value="shownCase">
        <template #disabled>
            <MenuItem aria-disabled="true" data-disabled-reason :danger="item.dangerous">
                <template v-if="hasLeading" #leading><MenuItemIcon :icon="item.icon" /></template>
                {{ label }}
                <MenuItemSub>{{ item.disabledReason }}</MenuItemSub>
            </MenuItem>
        </template>
        <template #link>
            <MenuItem :href="link" :download="page?.isDownload" :danger="item.dangerous">
                <template v-if="hasLeading" #leading><MenuItemIcon :icon="item.icon" /></template>
                {{ label }}
            </MenuItem>
        </template>
        <template #submenu>
            <MenuDataSubmenu :item="item" :aligned="aligned" @choose="emit('choose', $event)" />
        </template>
        <template #drill>
            <MenuItem aria-haspopup="true" :danger="item.dangerous" data-menu-drill @click="emit('drill', item)">
                <template v-if="hasLeading" #leading><MenuItemIcon :icon="item.icon" /></template>
                {{ label }}
                <template #trailing><Icon name="chevron" :size="12" /></template>
            </MenuItem>
        </template>
        <template #choice>
            <MenuItem radio :checked="chosen === true" @click="emit('choose', item)">
                <template v-if="hasLeading" #leading><MenuItemIcon :icon="item.icon" /></template>
                {{ label }}
            </MenuItem>
        </template>
        <template #chosen>
            <MenuItem :danger="item.dangerous" @click="emit('choose', item)">
                <template v-if="hasLeading" #leading><MenuItemIcon :icon="item.icon" /></template>
                {{ label }}
                <template v-if="item.shortcut" #trailing>
                    <KeyboardKey variant="bare">{{ item.shortcut }}</KeyboardKey>
                </template>
            </MenuItem>
        </template>
    </SwitchCase>
</template>
