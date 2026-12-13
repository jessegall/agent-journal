<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as an item of a menu; a plain link when all it does is go to its address. Its slots replace the
 * label and fill the item's leading and trailing sides.
 */

// ----------[ Setup ]----------

defineProps<{
    action: PageActionData;
    danger?: boolean;
}>();

// ----------[ Composables ]----------

const { linkOf, choose } = useHostedActions();
</script>

<template>
    <template v-if="linkOf(action)">
        <MenuItem
            :href="linkOf(action)"
            :download="action.isDownload"
            :only="action.only.length > 0 ? action.only : undefined"
            :danger="danger"
        >
            <template v-if="$slots.leading" #leading><slot name="leading" /></template>
            <slot>{{ action.label }}</slot>
            <template v-if="$slots.trailing" #trailing><slot name="trailing" /></template>
        </MenuItem>
    </template>
    <template v-else>
        <MenuItem :danger="danger" @click="choose(action)">
            <template v-if="$slots.leading" #leading><slot name="leading" /></template>
            <slot>{{ action.label }}</slot>
            <template v-if="$slots.trailing" #trailing><slot name="trailing" /></template>
        </MenuItem>
    </template>
</template>
