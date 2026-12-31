<script setup lang="ts">
import { computed } from "vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { translate } from "@shared/translate";
import { nameOf } from "../../fileTree";
import type { SearchRow } from "./searchRows";

/**
 * The bottom of the search window: how the search stands, the path of the marked row and what Tab and Enter do.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    status: string | null;
    row: SearchRow | null;
}>();

// ----------[ Computed ]----------

const name = computed(() => nameOf(props.row?.path ?? ""));
const folder = computed(() => props.row?.path?.slice(0, -name.value.length) ?? "");
const line = computed(() => (props.row?.line === undefined ? "" : `:${props.row.line}`));
const does = computed(() => translate(props.row?.path ? "code.frontend.search.open" : "code.frontend.search.run"));
</script>

<template>
    <div class="flex-none text-small text-text-3" role="status">
        <template v-if="status">
            <p class="border-t border-line px-4 py-2">{{ status }}</p>
        </template>
    </div>
    <div
        class="flex flex-none items-center gap-4 border-t border-line px-4 py-2 text-small text-text-3 max-[759px]:hidden"
    >
        <span class="min-w-0 flex-1 truncate">
            <template v-if="row?.path">
                {{ folder }}
                <span class="text-text">{{ name }}{{ line }}</span>
            </template>
        </span>
        <span class="flex items-center gap-1.5">
            <KeyboardKey variant="lined" decorative>{{ translate("code.frontend.search.tab_key") }}</KeyboardKey>
            {{ translate("code.frontend.search.next_tab") }}
        </span>
        <template v-if="row">
            <span class="flex items-center gap-1.5">
                <KeyboardKey variant="lined" decorative>↵</KeyboardKey>
                {{ does }}
            </span>
        </template>
    </div>
</template>
