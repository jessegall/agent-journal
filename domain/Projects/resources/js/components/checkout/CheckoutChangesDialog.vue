<script setup lang="ts">
import ChangedFileList from "./ChangedFileList.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import type { CheckoutChangesData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * The files one agent changed in its checkout since the last commit, as they were last read.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: { changes: CheckoutChangesData };
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.checkout.checkout_changes_dialog.title");
const CLOSE = translate("core.frontend.words.close");
</script>

<template>
    <OpenedDialog :title="TITLE" :close-label="CLOSE">
        <div class="px-4 pt-3.5 pb-4">
            <template v-if="content?.changes.files.length">
                <ChangedFileList :files="content.changes.files" />
            </template>
            <template v-else>
                <p class="text-body text-text-3" v-text="content?.changes.notice" />
            </template>
        </div>
    </OpenedDialog>
</template>
