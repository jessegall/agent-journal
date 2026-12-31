<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ExtensionButtons from "./ExtensionButtons.vue";
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import UpdateButton from "./UpdateButton.vue";
import type { ExtensionFetchData, ExtensionRowData } from "@/generated/types/core";

/**
 * One extension of the list: its name and where it stands, which open its page, then its menu and its switch, or the
 * buttons of its kept data.
 */

// ----------[ Setup ]----------

defineProps<{
    row: ExtensionRowData;
    extensionFetch: ExtensionFetchData | null;
}>();
</script>

<template>
    <div class="flex min-h-15 items-center gap-3 border-b border-line">
        <IconTile :icon="row.icon" :class="{ 'text-text-4': row.isOff }" />
        <component
            :is="row.href ? Link : 'div'"
            :href="row.href ?? undefined"
            class="min-w-0 flex-1 py-2"
            :class="{ 'hover:[&_b]:underline': row.href }"
        >
            <b class="block truncate text-empty font-medium" :class="row.isOff ? 'text-text-3' : 'text-text'">
                {{ row.name }}
            </b>
            <span class="block text-field whitespace-pre-line text-text-3">{{ row.line }}</span>
        </component>
        <template v-if="row.update">
            <UpdateButton :update="row.update" :extension-fetch="extensionFetch" />
        </template>
        <template v-if="row.menu">
            <ItemMenuButton :mark="row.menu.mark" :subject="row.name" square />
        </template>
        <template v-if="row.switch">
            <DomainSwitchToggle :domain-switch="row.switch" />
        </template>
        <ExtensionButtons :actions="row.actions" reloads="extensions" ghosts-danger />
    </div>
</template>
