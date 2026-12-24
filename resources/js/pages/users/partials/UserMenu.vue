<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { translate } from "@shared/translate";
import type { UserItemData } from "@/generated/types/core";

/**
 * What an owner can do with someone else: change their role, or delete them.
 */

// ----------[ Setup ]----------

defineProps<{
    user: UserItemData;
}>();
</script>

<template>
    <template v-if="!user.isYou">
        <Menu :label="translate('core.frontend.users.more_for', { name: user.name })" data-user-menu>
            <template v-if="user.changeRole">
                <PageActionMenuItem :action="user.changeRole" />
            </template>
            <template v-if="user.delete">
                <PageActionMenuItem :action="user.delete" />
            </template>
        </Menu>
    </template>
</template>
