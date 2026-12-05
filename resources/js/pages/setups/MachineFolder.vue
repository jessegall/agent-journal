<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import LocalFolderPicker from "@components/projects/LocalFolderPicker.vue";
import { choose, machineFolder } from "@/routes/setups";
import type { FolderSearchData } from "@generated/types/connections";
import type { MachineFolderPage } from "@generated/types/setups";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The step that connects a folder of the machine the journal runs on, with the same folder picker as Add project.
 */
const props = defineProps<MachineFolderPage & { folderSearch?: FolderSearchData | null }>();

const notice = ref<string | null>(null);

function connectFolder(searchId: string, path: string): void {
    router.post(
        machineFolder(props.cursor.runId).url,
        { revision: props.cursor.revision, id: searchId, path },
        { onError: (errors) => (notice.value = Object.values(errors).join(" ")) },
    );
}

function chooseStep(choice: string): void {
    router.post(choose({ run: props.cursor.runId, choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep :cursor="cursor" :title="title" :line="line">
        <div class="w-full" data-setup-machine-folder>
            <LocalFolderPicker
                :search="folderSearch ?? null"
                @confirm="connectFolder"
                @notice="(text) => (notice = text)"
                @cli="chooseStep(commandChoice)"
            />
        </div>
        <template v-if="notice !== null">
            <p role="status" class="text-small text-text-3" data-setup-notice>{{ notice }}</p>
        </template>
        <Button variant="bare" data-setup-repository-choice @click="chooseStep(repositoryChoice)">{{
            repositoryLabel
        }}</Button>
        <Button variant="ghost" size="sm" data-setup-back @click="chooseStep(backChoice)">{{ backLabel }}</Button>
    </SetupStep>
</template>
