<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref, useTemplateRef } from "vue";
import LocalFolderPicker from "@components/projects/LocalFolderPicker.vue";
import { machineFolder } from "@/routes/setups";
import type { FolderSearchData } from "@generated/types/connections";
import type { MachineFolderPage } from "@generated/types/setups";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";

/**
 * The step that connects a folder of the machine the journal runs on, with the same folder picker as Add project.
 */
const props = defineProps<MachineFolderPage & { folderSearch?: FolderSearchData | null }>();

const notice = ref<string | null>(null);
const picker = useTemplateRef<InstanceType<typeof LocalFolderPicker>>("picker");

function connectFolder(searchId: string, path: string): void {
    router.post(
        machineFolder(props.cursor.runId).url,
        { revision: props.cursor.revision, id: searchId, path },
        { onError: (errors) => (notice.value = Object.values(errors).join(" ")) },
    );
}
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" @act="picker?.chooseFolder()">
        <div class="w-full empty:hidden" data-setup-machine-folder>
            <LocalFolderPicker
                ref="picker"
                :search="folderSearch ?? null"
                @confirm="connectFolder"
                @notice="(text) => (notice = text)"
                @cli="chooseSetupStep(cursor, commandChoice)"
            >
                <template #idle />
            </LocalFolderPicker>
        </div>
        <template v-if="notice !== null">
            <p role="status" class="m-0 text-small text-text-3" data-setup-notice>{{ notice }}</p>
        </template>
    </SetupStepPageLayout>
</template>
