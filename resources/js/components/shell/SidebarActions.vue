<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { sectionsFor } from "@layouts/domainSections";
import type { ShellData } from "@/generated/types/all";

/**
 * What the sidebar offers above its pages: search of the whole journal, and what the domains add, such as the
 * notifications with their unread count; one under the other in the collapsed sidebar. It tells when one of those opened
 * something over the page, so a sidebar that covers a phone can close.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
    isMini?: boolean;
}>();

const emit = defineEmits<{
    opened: [];
}>();

// ----------[ Composables ]----------

const { isSearchOpen } = useShellOverlays();

// ----------[ Computed ]----------

const sections = computed(() => sectionsFor("shell", props.shell.menuOwners));
</script>

<template>
    <div
        class="flex items-center gap-1"
        :class="{ 'flex-col': isMini }"
        role="group"
        :aria-label="shell.actionsLabel"
        data-sidebar-actions
    >
        <IconButton icon="search" :label="shell.searchLabel" haspopup="dialog" @click="isSearchOpen = true" />
        <template v-for="(section, index) in sections" :key="index">
            <component :is="section" @opened="emit('opened')" />
        </template>
    </div>
</template>
