<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import VersionList from "@components/editor/VersionList.vue";
import type { EditorVersionData, PageActionData } from "@generated/types/core";
import { translate } from "@shared/translate";
import PagePanel from "./PagePanel.vue";

/**
 * The versions of a page of a book beside it, and the way to restore the one that is read.
 */

// ----------[ Setup ]----------

defineProps<{
    versions: EditorVersionData[];
    restore: PageActionData | null;
    closeHref: string;
}>();
</script>

<template>
    <PagePanel icon="clock" :title="translate('core.frontend.editor.history')" :close-href="closeHref">
        <VersionList :versions="versions" class="-mx-2 p-0!" />
        <template v-if="restore">
            <PageActionButton :action="restore" class="mt-3 @max-[1048px]/reading:w-full" />
        </template>
    </PagePanel>
</template>
