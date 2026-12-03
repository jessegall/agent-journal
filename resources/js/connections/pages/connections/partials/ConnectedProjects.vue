<script setup lang="ts">
import Button from "@library/Button";
import GroupLabel from "@library/GroupLabel";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportRowData } from "@library/CoreTypes";
import { connect, reattach } from "@generated/routes/connections/projects";

/**
 * Every folder of this machine with where it stands (doc 202 section 15): asked for, ready to connect, connecting,
 * connected or failed with what to do, each with its Connect, Retry, Check again or Reattach.
 */
defineProps<{ exports: ProjectExportRowData[]; refusal: string | null }>();

/** Where a folder stands: asked for, bound and ready to connect, or its project's state. */
function statusOf(folder: ProjectExportRowData): string {
    if (!folder.isBound) {
        return "Waiting: folder requested";
    }

    return folder.status === null ? "Ready to connect" : STATUS_WORDS[folder.status];
}

const STATUS_WORDS: Record<NonNullable<ProjectExportRowData["status"]>, string> = {
    preparing: "Connecting…",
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
        <template v-if="refusal">
            <p class="mt-2 text-badge text-danger" role="alert" data-export-refusal>{{ refusal }}</p>
        </template>
        <ul role="list" class="mt-2 flex flex-col gap-1">
            <template v-for="folder in exports" :key="folder.id">
                <li class="flex items-center gap-2 rounded-field px-1.5 py-1" data-exported-folder>
                    <span class="flex min-w-0 flex-1 flex-col leading-[1.25]">
                        <span class="truncate text-body text-text">{{ folder.id }}</span>
                        <small class="truncate font-mono text-badge text-text-3">{{ folder.machinePath }}</small>
                        <template v-if="folder.status === 'failed' && folder.diagnostic">
                            <small class="text-badge text-danger" role="alert">{{ folder.diagnostic }}</small>
                        </template>
                    </span>
                    <small class="text-badge text-text-3" data-exported-folder-status>{{ statusOf(folder) }}</small>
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
    </section>
</template>
