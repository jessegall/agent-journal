<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Menu from "@library/Menu";
import MenuItem from "@library/MenuItem";
import MenuItemLabel from "@library/MenuItemLabel";
import { document as documentRoute, openDocument } from "@generated/routes/documents";

/**
 * A document row's actions: its links and its history on the document's page, and Edit, which opens a draft.
 */
const props = defineProps<{ number: string }>();

function edit(): void {
    router.post(openDocument.url(props.number), {}, { preserveScroll: true });
}
</script>

<template>
    <Menu label="Document actions" data-document-actions>
        <div role="group" class="flex flex-col">
            <MenuItem :href="documentRoute.url(number, { query: { tab: 'links' } })"
                ><MenuItemLabel>Links</MenuItemLabel></MenuItem
            >
            <MenuItem :href="documentRoute.url(number, { query: { tab: 'history' } })"
                ><MenuItemLabel>History</MenuItemLabel></MenuItem
            >
            <MenuItem @click="edit"><MenuItemLabel>Edit</MenuItemLabel></MenuItem>
        </div>
    </Menu>
</template>
