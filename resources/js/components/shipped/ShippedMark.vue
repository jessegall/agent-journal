<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { ShippedStateData } from "@/generated/types/core";

/**
 * The mark in the header of a changed shipped record: a new version opens the comparison at once, a change offers the
 * original and the reset.
 */

// ----------[ Setup ]----------

defineProps<{
    state: ShippedStateData;
}>();

const emit = defineEmits<{
    view: [];
}>();
</script>

<template>
    <template v-if="state.isNewVersion">
        <SecondaryButton size="small" data-shipped-mark @click="emit('view')">
            <span class="size-1.5 flex-none rounded-full bg-loading" aria-hidden="true" />
            <span>{{ state.mark }}</span>
        </SecondaryButton>
    </template>
    <template v-else>
        <Menu :label="state.mark" look="bordered" data-shipped-mark>
            <template #trigger>
                <span>{{ state.mark }}</span>
                <Icon name="chevron-down" :size="12" />
            </template>
            <MenuItem @click="emit('view')">{{ state.viewLabel }}</MenuItem>
            <template v-if="state.reset">
                <PageActionMenuItem :action="state.reset" />
            </template>
        </Menu>
    </template>
</template>
