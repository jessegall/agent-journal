<script setup lang="ts">
import { router, useHttp, usePoll } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@library/Button";
import Dialog from "@library/Dialog";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportAttemptData, ProjectExportRowData } from "@library/CoreTypes";
import { connect, folderAttempts } from "@generated/routes/connections/projects";
import { cancel as cancelAttempt, confirm as confirmAttempt } from "@generated/routes/connections/projects/folder-attempts";
import FolderReportLine from "./FolderReportLine.vue";
import LinkProjectWays from "./LinkProjectWays.vue";

/**
 * Add project, a dialog as on every list page: the ways in on one row. A folder is added by one command run in it,
 * which reports the folder's real path for the owner to confirm; on a journal of this machine Choose a folder opens
 * the browser's folder chooser first, to name the folder in the instructions.
 */
const props = defineProps<{
    exports: ProjectExportRowData[];
    attempt: ProjectExportAttemptData | null;
    isLocalInstallation: boolean;
}>();

type IssuedCommand = { attemptId: string; codeLine: string; expiresAt: string };
type LinkWay = "repository" | "folder" | "cli";

const isOpen = ref(false);
const way = ref<LinkWay | null>(null);
/** The issued command, kept in this tab's memory only: no page prop, history entry or store ever holds its code. */
const issued = ref<IssuedCommand | null>(null);
const notice = ref<string | null>(null);
const issuing = useHttp({ folderName: null as string | null });
/** The folders the agent daemon holds that are no project yet, ready to connect. */
const listed = computed(() => props.exports.filter((folder) => folder.isBound && folder.status === null));
const isReported = computed(() => props.attempt?.status === "reported");
const isWaiting = computed(
    () => issued.value !== null && props.attempt?.id === issued.value.attemptId && !isReported.value,
);
const hasEnded = computed(() => issued.value !== null && props.attempt === null);

const { start: watchAttempt, stop: stopWatching } = usePoll(
    3000,
    { only: ["exportAttempt", "exports"] },
    { autoStart: false, background: "pause" },
);

watch(isWaiting, (waiting) => (waiting ? watchAttempt() : stopWatching()));

function open(): void {
    way.value = null;
    notice.value = null;
    isOpen.value = true;
}

function close(): void {
    stopWatching();
    isOpen.value = false;
}

async function choose(chosen: LinkWay): Promise<void> {
    way.value = chosen;
    notice.value = null;
    issued.value = null;

    if (chosen === "cli") {
        await issueCommand(null);
    }
}

/** The browser's folder chooser, where the journal runs on this machine; it gives the folder's name alone. */
async function chooseFolder(): Promise<void> {
    if (!("showDirectoryPicker" in window)) {
        await issueCommand(null);

        return;
    }

    try {
        const chooser = window as unknown as {
            showDirectoryPicker: (options: { mode: "read" }) => Promise<{ name: string }>;
        };
        const folder = await chooser.showDirectoryPicker({ mode: "read" });
        await issueCommand(folder.name);
    } catch (error) {
        way.value = null;
        notice.value = chooserNotice(error);
    }
}

function chooserNotice(error: unknown): string | null {
    const isCancelled = error instanceof DOMException && error.name === "AbortError";

    return isCancelled ? null : "This browser could not open its folder chooser: use Connect using CLI instead.";
}

/** Asks for a command over its own no-store request, never a page visit; a new command replaces any earlier one. */
async function issueCommand(folderName: string | null): Promise<void> {
    issuing.folderName = folderName;

    try {
        await issuing.post(folderAttempts().url, { onSuccess: takeCommand });
    } catch {
        notice.value = "The journal could not make a command: try again.";
    }
}

function takeCommand(command: unknown): void {
    issued.value = command as IssuedCommand;
    router.reload({ only: ["exportAttempt"] });
}

function confirmFolder(): void {
    if (props.attempt !== null) {
        sendPageAction(confirmAttempt(props.attempt.id), {}, { only: ["exports", "exportAttempt"], onSuccess: finish });
    }
}

function chooseAgain(): void {
    if (props.attempt !== null) {
        sendPageAction(cancelAttempt(props.attempt.id), {}, { only: ["exportAttempt"] });
    }

    issued.value = null;
    way.value = null;
}

function finish(): void {
    issued.value = null;
    close();
}

function connectFolder(folder: ProjectExportRowData): void {
    const data = { exportId: folder.id, label: folder.id };
    sendPageAction(connect(), data, { only: ["projects", "exports"], onSuccess: close });
}
</script>

<template>
    <Button variant="bordered" size="small" data-add-project @click="open">Add project</Button>
    <Dialog :open="isOpen" title="Add project" @close="close">
        <div class="flex h-[26rem] flex-col gap-3 overflow-y-auto" data-add-project-dialog>
            <LinkProjectWays :way="way" :is-local-installation="isLocalInstallation" @choose="choose" />
            <template v-if="notice !== null">
                <p role="status" class="text-small text-text-3" data-add-project-notice>{{ notice }}</p>
            </template>
            <template v-if="way === 'folder' && isLocalInstallation && issued === null">
                <div class="flex flex-col gap-2" data-folder-chooser>
                    <p class="text-small text-text">
                        Choose the folder on this computer that agents should work in. The browser tells the journal
                        only its name; a short command, run in that folder, then reports its full path for you to
                        confirm.
                    </p>
                    <div>
                        <Button variant="primary" data-open-folder-chooser @click="chooseFolder"
                            >Open folder chooser</Button
                        >
                    </div>
                </div>
            </template>
            <template v-if="isReported && attempt !== null">
                <div class="flex flex-col gap-2" data-confirm-folder>
                    <p class="text-small text-text">The command reported this folder:</p>
                    <code class="rounded-field bg-raised px-2 py-1.5 font-mono text-small break-all" data-reported-path>{{
                        attempt.reportedPath
                    }}</code>
                    <p class="text-small text-text-3">
                        Confirm it and the updater checks and adds it. That restarts the agent daemon, so agents may be
                        away for a moment.
                    </p>
                    <div class="flex justify-end gap-2">
                        <Button variant="ghost" data-choose-again @click="chooseAgain">Wrong folder? Choose again</Button>
                        <Button variant="primary" data-confirm-folder-submit @click="confirmFolder">Confirm folder</Button>
                    </div>
                </div>
            </template>
            <template v-else-if="isWaiting && issued !== null">
                <FolderReportLine
                    :code-line="issued.codeLine"
                    :expires-at="issued.expiresAt"
                    :folder-name="attempt?.folderName ?? null"
                    :is-local-installation="isLocalInstallation"
                    @cancel="chooseAgain"
                />
            </template>
            <template v-else-if="hasEnded">
                <p role="status" class="text-small text-text-3" data-attempt-ended>
                    This command ended. Choose a way again for a new one.
                </p>
            </template>
            <template v-else-if="listed.length > 0 && way === null">
                <div class="flex flex-col gap-1.5" data-listed-folders>
                    <p class="text-small text-text-3">Folders of this machine ready to connect:</p>
                    <div class="flex flex-wrap gap-2">
                        <template v-for="folder in listed" :key="folder.id">
                            <Button size="small" variant="bordered" @click="connectFolder(folder)">{{ folder.id }}</Button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </Dialog>
</template>
