<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import { translate } from "@shared/translate";
import type { SearchFileData } from "@generated/types/chat";

/** The lines around the selected match in a searched file. */

// ----------[ Setup ]----------

defineProps<Partial<SearchFileData>>();
</script>

<template>
    <OpenedDialog :title="path ?? translate('chat.frontend.search.file')" size="lg" body-height="tall">
        <template v-if="lines?.length && firstLine">
            <ol class="overflow-auto p-3 font-mono text-small leading-6" :start="firstLine">
                <li
                    v-for="(line, index) in lines"
                    :key="index"
                    class="ml-10 list-decimal whitespace-pre marker:text-text-3"
                    :class="{ 'bg-sel': index + firstLine === hitLine }"
                >{{ line }}</li>
            </ol>
        </template>
        <p v-else-if="path" class="p-3 text-field text-text-3">{{ translate("chat.frontend.search.file_unavailable") }}</p>
    </OpenedDialog>
</template>
