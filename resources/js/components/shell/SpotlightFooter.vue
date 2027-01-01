<script setup lang="ts">
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { keyLabel } from "@shared/keyLabel";
import { translate } from "@shared/translate";

/** The keys of the Spotlight under its list, and at the right how many results there are or that it still searches. */

// ----------[ Setup ]----------

defineProps<{
    status: string | null;
}>();

const SEARCH_KEYS = keyLabel(translate("core.frontend.shell.app_sidebar.search_shortcut"));
</script>

<template>
    <div class="flex gap-4 border-t border-line px-4 py-2 text-small text-text-3 max-[760px]:hidden">
        <span class="flex items-center gap-1.5">
            <KeyboardKey variant="lined" decorative>↵</KeyboardKey>
            {{ translate("core.frontend.spotlight.open") }}
        </span>
        <span class="flex items-center gap-1.5">
            <KeyboardKey variant="lined" decorative>{{ SEARCH_KEYS }}</KeyboardKey>
            {{ translate("core.frontend.spotlight.filters") }}
        </span>
        <span class="flex items-center gap-1.5">
            <KeyboardKey variant="lined" decorative>{{ translate("core.frontend.spotlight.escape") }}</KeyboardKey>
            {{ translate("core.frontend.spotlight.close") }}
        </span>
        <template v-if="status">
            <span class="ml-auto" role="status" data-search-status>{{ status }}</span>
        </template>
    </div>
</template>
