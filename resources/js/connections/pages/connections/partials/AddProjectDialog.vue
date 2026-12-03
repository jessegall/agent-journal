<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import Button from "@library/Button";
import Dialog from "@library/Dialog";
import Field from "@library/Field";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportRowData } from "@library/CoreTypes";
import { connect, folders as askExport } from "@generated/routes/connections/projects";
import LinkProjectWays from "./LinkProjectWays.vue";

/**
 * Add project, a dialog as on every list page: the ways in on one row (Home v6 step 33), a folder the machine already
 * lists to connect, or a folder's path for the updater to check and bind (doc 202 section 15).
 */
const props = defineProps<{ exports: ProjectExportRowData[] }>();

const isOpen = ref(false);
const way = ref<"folder" | "path" | null>(null);
const asked = reactive({ exportId: "", hostPath: "" });
const page = usePage();
const errors = computed(() => page.props.errors);
/** The folders the agent daemon holds that are no project yet, which Choose a folder offers. */
const listed = computed(() => props.exports.filter((folder) => folder.isBound && folder.status === null));

function open(): void {
    way.value = null;
    isOpen.value = true;
}

function close(): void {
    isOpen.value = false;
}

function connectFolder(folder: ProjectExportRowData): void {
    sendPageAction(connect(), { exportId: folder.id, label: folder.id }, { only: ["projects", "exports"], onSuccess: close });
}

function askFolder(): void {
    sendPageAction(askExport(), { ...asked }, { only: ["exports", "exportRefusal"], onSuccess: forgetAsked });
}

function forgetAsked(): void {
    asked.exportId = "";
    asked.hostPath = "";
    close();
}
</script>

<template>
    <Button variant="bordered" size="small" data-add-project @click="open">Add project</Button>
    <Dialog :open="isOpen" title="Add project" @close="close">
        <div class="flex flex-col gap-3" data-add-project-dialog>
            <LinkProjectWays :way="way" @choose="(chosen) => (way = chosen)" />
            <template v-if="way === 'folder'">
                <template v-if="listed.length > 0">
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Folders this machine lists" data-listed-folders>
                        <template v-for="folder in listed" :key="folder.id">
                            <Button size="small" variant="bordered" @click="connectFolder(folder)">{{ folder.id }}</Button>
                        </template>
                    </div>
                </template>
                <template v-else>
                    <p class="text-small text-text-3" data-no-listed-folders>
                        No folder of this machine waits to be connected. Enter a folder's path to add one.
                    </p>
                </template>
            </template>
            <template v-if="way === 'path'">
                <form class="flex flex-col gap-2" data-ask-folder @submit.prevent="askFolder">
                    <Field
                        v-model="asked.exportId"
                        label="Folder ID"
                        hint="Lowercase letters, digits and dashes, such as my-app. It names the project too."
                        :error="errors.exportId"
                    />
                    <Field
                        v-model="asked.hostPath"
                        label="Folder on the installation machine"
                        hint="The full path of one project folder, such as /home/me/projects/my app."
                        :error="errors.hostPath"
                    />
                    <p class="text-small text-text-3" data-daemon-note>
                        The updater checks this folder. Adding it restarts the agent daemon, so agents may be away for
                        a moment. When the folder is ready, choose Connect.
                    </p>
                    <div class="flex justify-end gap-2">
                        <Button variant="ghost" data-ask-folder-cancel @click="close">Cancel</Button>
                        <Button type="submit" variant="primary" data-ask-folder-submit>Request folder</Button>
                    </div>
                </form>
            </template>
        </div>
    </Dialog>
</template>
