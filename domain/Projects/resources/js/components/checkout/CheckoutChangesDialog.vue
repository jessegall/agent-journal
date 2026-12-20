<script setup lang="ts">
import ChangedFileList from "./ChangedFileList.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import type { CheckoutChangesData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * The files one agent changed in its checkout since the last commit, read with Git when the dialog opens.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: CheckoutChangesData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.checkout.checkout_changes_dialog.title");
const NOTHING_CHANGED = translate("projects.frontend.checkout.checkout_changes_dialog.nothing_changed");
const CLOSE = translate("projects.frontend.checkout.checkout_changes_dialog.close");
</script>

<template>
    <OpenedDialog :title="TITLE" :close-label="CLOSE">
        <div class="px-4 pt-3.5 pb-4">
            <template v-if="content?.files.length">
                <ChangedFileList :files="content.files" />
            </template>
            <template v-else>
                <p class="text-body text-text-3" v-text="NOTHING_CHANGED" />
            </template>
        </div>
    </OpenedDialog>
</template>
