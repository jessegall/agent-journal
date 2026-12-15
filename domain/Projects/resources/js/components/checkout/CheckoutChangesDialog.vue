<script setup lang="ts">
import ChangedFileList from "./ChangedFileList.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import type { CheckoutChangesData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * The files one agent changed in its checkout since the last commit, read with Git when the dialog opens.
 */

// ----------[ Setup ]----------

defineProps<{
    checkoutId: string;
    changes?: CheckoutChangesData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.checkout.checkout_changes_dialog.title");
const READING = translate("projects.frontend.checkout.checkout_changes_dialog.reading");
const NOTHING_CHANGED = translate("projects.frontend.checkout.checkout_changes_dialog.nothing_changed");
const CLOSE = translate("projects.frontend.checkout.checkout_changes_dialog.close");
</script>

<template>
    <ReadingDialog
        :title="TITLE"
        only="changes"
        :values="{ record: checkoutId }"
        :waiting-text="READING"
        :close-label="CLOSE"
        @close="emit('close')"
    >
        <div class="px-5 py-4">
            <template v-if="changes?.files.length">
                <ChangedFileList :files="changes.files" />
            </template>
            <template v-else>
                <p class="text-body text-text-3" v-text="NOTHING_CHANGED" />
            </template>
        </div>
    </ReadingDialog>
</template>
