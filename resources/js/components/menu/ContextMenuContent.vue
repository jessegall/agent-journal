<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { MenuItemData, ShellData } from "@/generated/types/core";
import { useMenuHost } from "@shared/useContextMenu";

/**
 * What the shell's context menu shows, in a menu or in a sheet: the groups of the open menu, or a line while it is read,
 * when it is empty or unavailable, and Retry when the read failed.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    choose: [item: MenuItemData];
}>();

// ----------[ Composables ]----------

const host = useMenuHost();
const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const texts = computed(() => page.props.shell?.menu ?? null);
const hasItems = computed(() => host.menu.value?.groups.some((group) => group.items.length > 0) ?? false);

const shownCase = computed(() => {
    if (host.status.value === "ready") return hasItems.value ? "menu" : "empty";

    return host.status.value;
});

const statusText = computed(() => {
    if (shownCase.value === "loading") return texts.value?.loading;
    if (shownCase.value === "unavailable") return texts.value?.unavailable;

    return texts.value?.empty;
});
</script>

<template>
    <SwitchCase :value="shownCase">
        <template #menu>
            <MenuDataGroups :menu="host.menu.value!" @choose="emit('choose', $event)" />
        </template>
        <template #failed>
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-failed>{{ texts?.failed }}</p>
            <div class="flex justify-end px-1.5 pb-1.5">
                <GhostButton data-context-retry @click="host.read">{{ page.props.shell?.retry }}</GhostButton>
            </div>
        </template>
        <template #default>
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-status>{{ statusText }}</p>
        </template>
    </SwitchCase>
</template>
