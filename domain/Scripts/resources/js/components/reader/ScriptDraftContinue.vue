<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { newestDraft, NEW_SCRIPT } from "../../scriptDrafts";
import { useHistoryScope } from "@shared/scopedHistoryKey";
import { translate } from "@shared/translate";
import { newMethod as newScript } from "@generated/routes/scripts";

/**
 * Above the scripts list: the offer to go on with a new script this browser still holds.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const scope = useHistoryScope();

// ----------[ Computed ]----------

const draft = computed(() => newestDraft(scope.value, NEW_SCRIPT));
</script>

<template>
    <template v-if="draft">
        <Link
            :href="newScript.url()"
            class="mx-3 mt-3 flex flex-col gap-0.5 rounded-field border border-border-2 bg-bg-2 px-3 py-2.5"
            data-script-draft-continue
        >
            <span class="text-body font-semibold">{{ translate("scripts.frontend.draft_continue.title") }}</span>
            <span class="truncate text-small text-text-3">
                {{ draft.name || translate("scripts.frontend.draft_continue.unnamed") }}
            </span>
        </Link>
    </template>
</template>
