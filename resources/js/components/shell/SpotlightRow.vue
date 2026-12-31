<script setup lang="ts">
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { keyLabel } from "@shared/keyLabel";
import { translate } from "@shared/translate";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSidebarMini } from "./sidebarMini";
import SidebarRow from "./SidebarRow.vue";

/**
 * The row below Help that opens the Spotlight, with the keys that do the same at its end. A phone has no such keys.
 */

// ----------[ Setup ]----------

const LABEL = translate("core.frontend.spotlight.label");
const KEYS = keyLabel(translate("core.frontend.shell.app_sidebar.search_shortcut"));

// ----------[ Composables ]----------

const { isSearchOpen } = useShellOverlays();
const isMini = useSidebarMini();
</script>

<template>
    <SidebarRow :label="LABEL" icon="search" :is-mini="isMini" data-spotlight-row @click="isSearchOpen = true">
        <template v-if="!isMini">
            <KeyboardKey variant="lined" decorative class="max-[760px]:hidden">{{ KEYS }}</KeyboardKey>
        </template>
    </SidebarRow>
</template>
