<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, reactive } from "vue";
import Button from "@library/Button";
import Field from "@library/Field";
import GroupLabel from "@library/GroupLabel";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportRowData } from "@library/CoreTypes";
import { connect, folders as askExport, reattach } from "@generated/routes/connections/projects";

/**
 * The folders of this machine agents can work in, each with its machine path: one the owner just asked for waits for
 * the updater to bind it, one not connected yet is connected as a project named after it, one whose preparation failed
 * shows why and is tried again, and a connected one is checked again. Below them the owner asks for another folder.
 */
defineProps<{ exports: ProjectExportRowData[]; refusal: string | null }>();

const asked = reactive({ exportId: "", hostPath: "" });
const page = usePage();
const errors = computed(() => page.props.errors);

function askFolder(): void {
    sendPageAction(askExport(), { ...asked }, { only: ["exports", "exportRefusal"], onSuccess: forgetAsked });
}

function forgetAsked(): void {
    asked.exportId = "";
    asked.hostPath = "";
}

const STATUS_WORDS: Record<NonNullable<ProjectExportRowData["status"]>, string> = {
    preparing: "Preparing",
    ready: "Connected",
    failed: "Failed",
    removed: "Removed",
};

const CONNECT_WORDS: Record<"new" | "failed" | "ready", string> = {
    new: "Connect",
    failed: "Retry",
    ready: "Check again",
};

function connectFolder(folder: ProjectExportRowData): void {
    sendPageAction(connect(), { exportId: folder.id, label: folder.id }, { only: ["projects", "exports"] });
}

function reattachFolder(projectId: string): void {
    sendPageAction(reattach(projectId), {}, { only: ["projects", "exports"] });
}
</script>

<template>
    <section class="border-t border-line px-3 pt-3 pb-2" data-exported-folders>
        <GroupLabel>Folders on this machine</GroupLabel>
        <ul role="list" class="mt-1.5 flex flex-col gap-1">
            <template v-for="folder in exports" :key="folder.id">
                <li class="flex items-center gap-2 rounded-field px-1.5 py-1" data-exported-folder>
                    <span class="flex min-w-0 flex-1 flex-col leading-[1.25]">
                        <span class="truncate text-body text-text">{{ folder.id }}</span>
                        <small class="truncate font-mono text-badge text-text-3">{{ folder.machinePath }}</small>
                        <template v-if="folder.status === 'failed' && folder.diagnostic">
                            <small class="text-badge text-danger" role="alert">{{ folder.diagnostic }}</small>
                        </template>
                    </span>
                    <template v-if="!folder.isBound">
                        <small class="text-badge text-text-3" data-exported-folder-status>Being added</small>
                    </template>
                    <template v-if="folder.status">
                        <small class="text-badge text-text-3" data-exported-folder-status>{{
                            STATUS_WORDS[folder.status]
                        }}</small>
                    </template>
                    <template v-if="folder.status === 'removed' && folder.projectId">
                        <Button
                            size="small"
                            variant="bordered"
                            data-reattach-folder
                            @click="reattachFolder(folder.projectId)"
                            >Reattach</Button
                        >
                    </template>
                    <template v-if="folder.isBound && folder.status !== 'removed' && folder.status !== 'preparing'">
                        <Button size="small" variant="bordered" data-connect-folder @click="connectFolder(folder)">{{
                            CONNECT_WORDS[folder.status ?? "new"]
                        }}</Button>
                    </template>
                </li>
            </template>
        </ul>
        <template v-if="refusal">
            <p class="mt-1.5 text-badge text-danger" role="alert" data-export-refusal>{{ refusal }}</p>
        </template>
        <form class="mt-2 flex flex-col gap-2" data-ask-folder @submit.prevent="askFolder">
            <Field
                v-model="asked.exportId"
                label="Name"
                hint="Lowercase letters, digits and dashes, such as my-app."
                size="sm"
                :error="errors.exportId"
            />
            <Field
                v-model="asked.hostPath"
                label="Folder on this machine"
                hint="The full path, such as /home/me/projects/my-app. Agents can use it within a minute."
                size="sm"
                :error="errors.hostPath"
            />
            <Button type="submit" size="small" variant="bordered" data-ask-folder-submit
                >Add folder</Button
            >
        </form>
    </section>
</template>
