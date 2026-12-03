<script setup lang="ts">
import { router, useHttp, usePoll } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@library/Button";
import Card from "@library/Card";
import CenteredState from "@library/CenteredState";
import Dialog from "@library/Dialog";
import DialogHeader from "@library/DialogHeader";
import GroupLabel from "@library/GroupLabel";
import Icon from "@library/Icon";
import InlineLoading from "@library/InlineLoading";
import NameBlock from "@library/NameBlock";
import OutcomeMark from "@library/OutcomeMark";
import OutcomeText from "@library/OutcomeText";
import Stack from "@library/Stack";
import StepBars from "@library/StepBars";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportAttemptData, ProjectExportRowData } from "@library/CoreTypes";
import { connect, folderAttempts } from "@generated/routes/connections/projects";
import { cancel as cancelAttempt, confirm as confirmAttempt } from "@generated/routes/connections/projects/folder-attempts";
import FolderReportLine from "./FolderReportLine.vue";
import GithubWay from "./GithubWay.vue";
import LinkProjectWays from "./LinkProjectWays.vue";
import type { RepositoryAccountData } from "@library/CoreTypes";
import type { RepositoryData } from "@generated/types/connections";
import { projectWays, type LinkWay } from "./projectWays";
import HintText from "@library/HintText";

/**
 * Add project, a dialog as on every list page: the ways in on one row. A folder is added by one command run in it,
 * which reports the folder's real path for the owner to confirm; on a journal of this machine Choose a folder opens
 * the browser's folder chooser first, to name the folder in the instructions.
 */
const props = defineProps<{
    exports: ProjectExportRowData[];
    attempt: ProjectExportAttemptData | null;
    isLocalInstallation: boolean;
    githubAccount: RepositoryAccountData;
}>();

type IssuedCommand = { attemptId: string; codeLine: string; expiresAt: string };


const isOpen = ref(false);
const chosen = ref<LinkWay | null>(null);
const sawAttempt = ref(false);
/** The repository picked on the GitHub screen, which Add project clones into a new project. */
const repository = ref<RepositoryData | null>(null);
/** The issued command, kept in this tab's memory only: no page prop, history entry or store ever holds its code. */
const issued = ref<IssuedCommand | null>(null);
const notice = ref<string | null>(null);
const issuing = useHttp({ folderName: null as string | null });
/** The folders the agent daemon holds that are no project yet, ready to connect. */
const listed = computed(() => props.exports.filter((folder) => folder.isBound && folder.status === null));
const isReported = computed(() => props.attempt?.status === "reported");
const hasEnded = computed(() => issued.value !== null && sawAttempt.value && props.attempt === null);
const isWaiting = computed(() => issued.value !== null && !isReported.value && !hasEnded.value);
/** The dialog's step: choosing a way, following it, then confirming the reported folder. */
const step = computed(() => {
    if (isReported.value) {
        return 3;
    }

    return chosen.value !== null ? 2 : 1;
});

const { start: watchAttempt, stop: stopWatching } = usePoll(
    3000,
    { only: ["exportAttempt", "exports"], preserveErrors: true },
    { autoStart: false, background: "pause" },
);

watch(() => isOpen.value && isWaiting.value, (waiting) => (waiting ? watchAttempt() : stopWatching()));
watch(() => props.attempt, (attempt) => {
    if (attempt !== null && attempt.id === issued.value?.attemptId) sawAttempt.value = true;
});

function open(): void {
    notice.value = null;
    isOpen.value = true;
}

function close(): void {
    stopWatching();
    isOpen.value = false;
}

function continueWith(chosenWay: LinkWay | null): void {
    if (chosenWay === null || issuing.processing) return;

    chosen.value = chosenWay;
    notice.value = null;

    if (chosenWay === "cli") void issueCommand(null);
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
        chosen.value = null;
    }
}

function takeCommand(command: unknown): void {
    sawAttempt.value = false;
    issued.value = command as IssuedCommand;
    router.reload({
        only: ["exportAttempt"],
        preserveErrors: true,
        onSuccess: () => (sawAttempt.value = true),
    });
}

function confirmFolder(): void {
    if (props.attempt !== null) {
        notice.value = null;
        sendPageAction(confirmAttempt(props.attempt.id), {}, {
            only: ["exports", "exportAttempt", "projects", "machineFolders"],
            onSuccess: finish,
            onError: showRefusal,
        });
    }
}

/** A refused confirm, such as a folder linked already, says why in the dialog. */
function showRefusal(errors: Record<string, string>): void {
    notice.value = Object.values(errors).join(" ");
}

/** Sends the picked repository to be cloned into a new project; the page lists it once the clone is ready. */
function addRepository(): void {
    const address = props.githubAccount.importAddress;
    if (repository.value === null || !address) return;

    const data = { repositoryId: repository.value.id, fullName: repository.value.fullName };
    router.post(address, data, { only: ["projects", "exports"], preserveScroll: true, onSuccess: close });
}

function chooseAgain(): void {
    if (props.attempt !== null) {
        sendPageAction(cancelAttempt(props.attempt.id), {}, { only: ["exportAttempt"] });
    }

    issued.value = null;
    sawAttempt.value = false;
    chosen.value = null;
    notice.value = null;
}

function finish(): void {
    issued.value = null;
    sawAttempt.value = false;
    chosen.value = null;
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
        <template #header>
            <DialogHeader title="Add project" @close="close">
                <template #trailing><StepBars :count="3" :step="step" /></template>
            </DialogHeader>
        </template>
        <Stack gap="wide" class="h-[26rem]" data-add-project-dialog>
            <template v-if="chosen !== null">
                <div class="flex items-center gap-2.5 rounded-field border border-line p-2.5">
                    <Icon :name="projectWays[chosen].icon" :size="16" />
                    <NameBlock tight><template #title>{{ projectWays[chosen].title }}</template></NameBlock>
                </div>
            </template>
            <template v-if="notice !== null">
                <p role="status" class="text-small text-text-3" data-add-project-notice>{{ notice }}</p>
            </template>
            <template v-if="isReported && attempt !== null">
                <Stack data-confirm-folder>
                    <Card tone="plain" radius="field">
                        <NameBlock tight mono>
                            <template #title>{{ attempt.folderName ?? "Reported folder" }}</template>
                            <template #subline>
                                <span data-reported-path>
                                    <template v-if="attempt.hostMachineName">{{ attempt.hostMachineName }} · </template>{{ attempt.reportedPath }}
                                </span>
                            </template>
                        </NameBlock>
                    </Card>
                    <template v-if="attempt.hostMachineName">
                        <HintText>Confirm the folder to link it from {{ attempt.hostMachineName }} as a project of its own.</HintText>
                    </template>
                    <template v-else>
                        <HintText>
                            Confirm the folder and the updater will add it. The agent daemon restarts, so agents may be
                            unavailable for a moment.
                        </HintText>
                    </template>
                </Stack>
            </template>
            <template v-else-if="isWaiting && issued !== null">
                <FolderReportLine :key="issued.attemptId" :code-line="issued.codeLine" :expires-at="issued.expiresAt"
                    :folder-name="attempt?.folderName ?? null" />
            </template>
            <template v-else-if="hasEnded">
                <CenteredState role="status" data-attempt-ended>
                    <OutcomeMark tone="quiet"><Icon name="clock" :size="18" /></OutcomeMark>
                    <h3 class="font-semibold">This command ended</h3>
                    <OutcomeText>Choose a way to make a new one-time command.</OutcomeText>
                </CenteredState>
            </template>
            <template v-else-if="issuing.processing">
                <InlineLoading>Making the command…</InlineLoading>
            </template>
            <template v-else-if="chosen === 'repository'">
                <GithubWay v-model="repository" :account="githubAccount" />
            </template>
            <template v-else-if="chosen === 'folder'">
                <CenteredState data-folder-chooser>
                    <OutcomeMark tone="quiet"><Icon name="folder" :size="18" /></OutcomeMark>
                    <h3 class="font-semibold">Choose the folder agents should work in</h3>
                    <OutcomeText>The browser tells the journal its name. Run the command in the folder to report its full path.</OutcomeText>
                    <Button variant="primary" data-open-folder-chooser @click="chooseFolder">Open folder chooser</Button>
                </CenteredState>
            </template>
            <template v-else>
                <LinkProjectWays :is-local-installation="isLocalInstallation" :github-account="githubAccount"
                    @open="continueWith" />
                <template v-if="listed.length">
                    <Stack gap="tight" data-listed-folders>
                        <GroupLabel>Ready to connect on this machine</GroupLabel>
                        <div class="flex flex-wrap gap-2">
                            <template v-for="folder in listed" :key="folder.id">
                                <Button size="small" variant="bordered" @click="connectFolder(folder)">{{ folder.id }}</Button>
                            </template>
                        </div>
                    </Stack>
                </template>
            </template>
        </Stack>
        <template #footer>
            <template v-if="isReported">
                <Button data-choose-again @click="chooseAgain">Wrong folder? Choose again</Button>
                <Button variant="primary" data-confirm-folder-submit @click="confirmFolder">Confirm folder</Button>
            </template>
            <template v-else-if="isWaiting">
                <Button data-cancel-command @click="chooseAgain">Cancel command</Button>
            </template>
            <template v-else-if="hasEnded">
                <Button @click="close">Close</Button>
                <Button variant="primary" data-choose-again @click="chooseAgain">Choose again</Button>
            </template>
            <template v-else>
                <template v-if="chosen !== null">
                    <Button data-way-back @click="chooseAgain">Back</Button>
                </template>
                <Button @click="close">Cancel</Button>
                <template v-if="chosen === 'repository' && repository !== null && githubAccount.importAddress">
                    <Button variant="primary" data-add-repository @click="addRepository">Add project</Button>
                </template>
            </template>
        </template>
    </Dialog>
</template>
