<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import ChangedFileList from "./ChangedFileList.vue";
import Dialog from "@components/dialog/Dialog.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ProjectChangesData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * The files one agent changed in its checkout since the last commit, read with Git when the dialog opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    checkoutId: string;
    changes?: ProjectChangesData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.checkout.checkout_changes_dialog.title");
const READING = translate("projects.frontend.checkout.checkout_changes_dialog.reading");
const NOTHING_CHANGED = translate("projects.frontend.checkout.checkout_changes_dialog.nothing_changed");
const CLOSE = translate("projects.frontend.checkout.checkout_changes_dialog.close");

// ----------[ Computed ]----------

const files = computed(() => props.changes?.checkouts.find((checkout) => checkout.checkoutId === props.checkoutId)?.files);
const shown = computed(() => shownOf(files.value));

// ----------[ Lifecycle ]----------

onMounted(() => router.reload({ only: ["changes"], preserveErrors: true }));

// ----------[ Methods ]----------

function shownOf(changed: string[] | undefined): "loading" | "none" | "files" {
    if (changed === undefined) return "loading";

    return changed.length === 0 ? "none" : "files";
}
</script>

<template>
    <Dialog open :title="TITLE" @close="emit('close')">
        <div class="px-5 py-4">
            <SwitchCase :value="shown">
                <template #loading><LoadingText :text="READING" /></template>
                <template #none><p class="text-body text-text-3" v-text="NOTHING_CHANGED" /></template>
                <template #files><ChangedFileList :files="files ?? []" /></template>
            </SwitchCase>
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ CLOSE }}</GhostButton>
        </template>
    </Dialog>
</template>
