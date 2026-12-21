<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as an item of a menu; a plain link when all it does is go to its address.
 */

// ----------[ Setup ]----------

defineProps<{
    action: PageActionData;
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
        >
            {{ action.label }}
        </MenuItem>
    </template>
    <template v-else>
        <MenuItem :danger="action.isDangerous" @click="choose(action)">{{ action.label }}</MenuItem>
    </template>
</template>
