<script setup lang="ts">
import { router, useHttp } from "@inertiajs/vue3";
import type { Page } from "@inertiajs/core";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import Card from "@components/layout/Card.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import Icon from "@components/icon/Icon.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import FolderSearchResults from "./FolderSearchResults.vue";
import RepositoryImport from "./RepositoryImport.vue";
import NameBlock from "@components/Text/NameBlock.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Stack from "@components/layout/Stack.vue";
import { sendPageAction } from "@shared/pageActions";
import { useAppContext } from "@shared/appContext";
import type { ProjectExportAttemptData, ProjectExportListItemData } from "@shared/CoreTypes";
import { connect, folderAttempts, folderSearch } from "@generated/routes/connections/projects";
import {
    cancel as cancelAttempt,
    confirm as confirmAttempt,
} from "@generated/routes/connections/projects/folder-attempts";
import { confirm as confirmSearch } from "@generated/routes/connections/projects/folder-search";
import FolderReportLine from "./FolderReportLine.vue";
import GithubWay from "./GithubWay.vue";
import LinkProjectWays from "./LinkProjectWays.vue";
import type { RepositoryAccountData } from "@shared/CoreTypes";
import type { FolderSearchData, RepositoryData } from "@generated/types/connections";
import { projectWays, type LinkWay } from "./projectWays";
import HintText from "@components/Text/HintText.vue";

/**
 * Add project, a dialog as on every list page: the ways in on one row. A folder is added by one command run in it,
 * which reports the folder's real path for the owner to confirm; on a journal of this machine Choose a folder opens
 * the browser's folder chooser first, to name the folder in the instructions.
 */
const props = withDefaults(
    defineProps<{
        exports: ProjectExportListItemData[];
        attempt: ProjectExportAttemptData | null;
        githubAccount: RepositoryAccountData;
        search?: FolderSearchData | null;
        refreshProps?: string[];
    }>(),
    { refreshProps: () => [] },
);
const { installation } = useAppContext();
/** Folders on this machine can be linked only when the journal runs on it. */
const isLocalInstallation = computed(() => !installation.value.isHosted);
const emit = defineEmits<{ linked: [folderId: string] }>();

type IssuedCommand = { attemptId: string; codeLine: string; expiresAt: string };

const isOpen = ref(false);
const chosen = ref<LinkWay | null>(null);
const sawAttempt = ref(false);
/** The repository picked on the GitHub screen, which Add project clones into a new project. */
const repository = ref<RepositoryData | null>(null);
/** The issued command, kept in this tab's memory only: no page prop, history entry or store ever holds its code. */
const issued = ref<IssuedCommand | null>(null);
const notice = ref<string | null>(null);
const searchName = ref("");
const previousSearch = ref<string | null>(null);
const isImportShown = ref(false);
const replacedImport = ref<string | null>(null);
const clone = computed(() => {
    const attempt = props.githubAccount.latestImport;

    if (
        !isImportShown.value ||
        attempt?.repositoryId !== repository.value?.id ||
        attempt?.id === replacedImport.value
    ) {
        return undefined;
    }

    return attempt;
});
watch(clone, (attempt) => {
    if (attempt?.status === "cloned") {
        emit("linked", attempt.folder);
    }
});
const title = computed(() => {
    if (isImportShown.value) return `Adding ${repository.value?.fullName.split("/").at(-1) ?? "repository"}`;

    return chosen.value === null ? "Add project" : projectWays[chosen.value].title;
});
const issuing = useHttp({ folderName: null as string | null });
/** The folders the agent daemon holds that are no project yet, ready to connect. */
const listed = computed(() => props.exports.filter((folder) => folder.isBound && folder.status === null));
const isReported = computed(() => props.attempt?.status === "reported");
const hasEnded = computed(() => issued.value !== null && sawAttempt.value && props.attempt === null);
const isWaiting = computed(() => issued.value !== null && !isReported.value && !hasEnded.value);
watch(
    () => props.attempt,
    (attempt) => {
        if (attempt !== null && attempt.id === issued.value?.attemptId) sawAttempt.value = true;
    },
);

function open(): void {
    notice.value = null;
    isOpen.value = true;
}

defineExpose({ open });

function close(): void {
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
        notice.value =
            "This browser cannot open a folder picker. Use Connect using CLI, or open the journal in a browser that can.";

        return;
    }

    try {
        const chooser = window as unknown as {
            showDirectoryPicker: (options: { mode: "read" }) => Promise<{ name: string }>;
        };
        const folder = await chooser.showDirectoryPicker({ mode: "read" });
        searchName.value = folder.name;
        findFolder("");
    } catch (error) {
        notice.value = chooserNotice(error);
    }
}

function findFolder(within: string): void {
    notice.value = null;
    previousSearch.value = props.search?.id ?? null;
    sendPageAction(
        folderSearch(),
        { name: searchName.value, within },
        {
            only: ["folderSearch"],
            onError: (errors) => {
                searchName.value = "";
                showRefusal(errors);
            },
        },
    );
}

function linkFoundFolder(path: string): void {
    if (!props.search) return;

    sendPageAction(
        confirmSearch(),
        { id: props.search.id, path },
        {
            only: ["exportItems", "projects", "layout", "target", ...props.refreshProps],
            onSuccess: finishLink,
            onError: showRefusal,
        },
    );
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
        sendPageAction(
            confirmAttempt(props.attempt.id),
            {},
            {
                only: [
                    "exportItems",
                    "exportAttempt",
                    "projects",
                    "machineFolders",
                    "layout",
                    "target",
                    ...props.refreshProps,
                ],
                onSuccess: finishLink,
                onError: showRefusal,
            },
        );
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
    const last = props.githubAccount.latestImport;
    replacedImport.value = last && last.hasEnded ? last.id : null;
    isImportShown.value = true;
    router.post(address, data, {
        only: ["projects", "exportItems", "githubAccount", "layout", "target", ...props.refreshProps],
        preserveScroll: true,
        onError: (errors) => {
            isImportShown.value = false;
            showRefusal(errors);
        },
    });
}

function stopClone(): void {
    const address = clone.value?.stopAddress;
    if (!address) return;

    sendPageAction(
        { url: address, method: "post" },
        {},
        {
            only: ["githubAccount", "layout", "exportItems"],
            onError: showRefusal,
        },
    );
}

function chooseRepositoryAgain(): void {
    isImportShown.value = false;
    repository.value = null;
}

function chooseAgain(): void {
    searchName.value = "";
    isImportShown.value = false;
    if (props.attempt !== null) {
        sendPageAction(cancelAttempt(props.attempt.id), {}, { only: ["exportAttempt"] });
    }

    issued.value = null;
    sawAttempt.value = false;
    chosen.value = null;
    notice.value = null;
}

function finishLink(page: Page): void {
    const id = page.flash.linkedFolderId;
    if (typeof id === "string") {
        emit("linked", id);
    }

    issued.value = null;
    sawAttempt.value = false;
    chosen.value = null;
    close();
}

function connectFolder(folder: ProjectExportListItemData): void {
    const data = { exportId: folder.id, label: folder.id };
    sendPageAction(connect(), data, {
        only: ["projects", "exportItems", "layout", "target", ...props.refreshProps],
        onSuccess: () => {
            emit("linked", folder.id);
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="isOpen" :title="title" size="lg" @close="close">
        <template #header>
            <DialogHeader :title="title" @close="close" />
        </template>
        <Stack gap="wide" class="h-[26rem]" data-add-project-dialog>
            <template v-if="notice !== null">
                <p role="status" class="text-small text-text-3" data-add-project-notice>{{ notice }}</p>
            </template>
            <template v-if="isImportShown">
                <template v-if="clone"><RepositoryImport :attempt="clone" /></template>
                <template v-else><InlineLoading>Starting the clone…</InlineLoading></template>
            </template>
            <template v-else-if="isReported && attempt !== null">
                <Stack data-confirm-folder>
                    <Card tone="plain" radius="field">
                        <NameBlock tight mono>
                            <template #title>{{ attempt.folderName ?? "Reported folder" }}</template>
                            <template #subline>
                                <span data-reported-path>
                                    <template v-if="attempt.hostMachineName">{{ attempt.hostMachineName }} · </template
                                    >{{ attempt.reportedPath }}
                                </span>
                            </template>
                        </NameBlock>
                    </Card>
                    <template v-if="attempt.hostMachineName">
                        <HintText
                            >Confirm the folder to link it from {{ attempt.hostMachineName }} as a project of its
                            own.</HintText
                        >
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
                <FolderReportLine
                    :key="issued.attemptId"
                    :code-line="issued.codeLine"
                    :expires-at="issued.expiresAt"
                    :folder-name="attempt?.folderName ?? null"
                />
            </template>
            <template v-else-if="hasEnded">
                <CenteredState role="status" data-attempt-ended>
                    <OutcomeMark tone="quiet"><Icon name="clock" :size="18" /></OutcomeMark>
                    <h3 class="font-semibold">This command stopped working</h3>
                    <OutcomeText>Choose a connection method to try again.</OutcomeText>
                </CenteredState>
            </template>
            <template v-else-if="issuing.processing">
                <InlineLoading>Making the command…</InlineLoading>
            </template>
            <template v-else-if="chosen === 'repository'">
                <GithubWay v-model="repository" :account="githubAccount" @cli="continueWith('cli')" />
            </template>
            <template v-else-if="chosen === 'folder'">
                <template v-if="search && searchName && search.name === searchName && search.id !== previousSearch">
                    <FolderSearchResults
                        :search="search"
                        @confirm="linkFoundFolder"
                        @narrow="findFolder"
                        @cli="continueWith('cli')"
                    />
                </template>
                <template v-else-if="searchName">
                    <InlineLoading>Looking for {{ searchName }} on this machine…</InlineLoading>
                </template>
                <template v-else>
                    <CenteredState data-folder-chooser>
                        <OutcomeMark tone="quiet"><Icon name="folder" :size="18" /></OutcomeMark>
                        <h3 class="font-semibold">Choose the folder agents should work in</h3>
                        <OutcomeText
                            >The journal looks for the folder in the installation’s search folders.</OutcomeText
                        >
                        <Button variant="primary" data-open-folder-chooser @click="chooseFolder"
                            >Open folder chooser</Button
                        >
                    </CenteredState>
                </template>
            </template>
            <template v-else>
                <LinkProjectWays
                    :is-local-installation="isLocalInstallation"
                    :github-account="githubAccount"
                    @open="continueWith"
                />
                <template v-if="isLocalInstallation && listed.length">
                    <Stack gap="tight" data-listed-folders>
                        <GroupLabel>Ready to add on this machine</GroupLabel>
                        <div class="flex flex-wrap gap-2">
                            <template v-for="folder in listed" :key="folder.id">
                                <Button size="small" variant="bordered" @click="connectFolder(folder)">{{
                                    folder.id
                                }}</Button>
                            </template>
                        </div>
                    </Stack>
                </template>
            </template>
        </Stack>
        <template #footer>
            <template v-if="isImportShown">
                <template v-if="clone?.status === 'failed' || clone?.status === 'cancelled'">
                    <Button class="mr-auto" @click="chooseRepositoryAgain">Choose another repository</Button>
                    <Button variant="primary" @click="addRepository">Try again</Button>
                </template>
                <template v-else>
                    <template v-if="clone?.stopAddress">
                        <Button variant="danger" class="mr-auto" @click="stopClone">Stop the clone</Button>
                    </template>
                    <Button @click="close">Close</Button>
                </template>
            </template>
            <template v-else-if="isReported">
                <Button data-choose-again @click="chooseAgain">Wrong folder? Choose again</Button>
                <Button variant="primary" data-confirm-folder-submit @click="confirmFolder">Confirm folder</Button>
            </template>
            <template v-else-if="isWaiting">
                <Button class="mr-auto" data-way-back @click="chooseAgain">Back</Button>
                <Button data-cancel-command @click="close">Close</Button>
            </template>
            <template v-else-if="hasEnded">
                <Button @click="close">Close</Button>
                <Button variant="primary" @click="continueWith('cli')">Make a new command</Button>
            </template>
            <template v-else>
                <template v-if="chosen !== null">
                    <Button class="mr-auto" data-way-back @click="chooseAgain">Back</Button>
                </template>
                <Button @click="close">Cancel</Button>
                <template v-if="chosen === 'repository' && githubAccount.isConnected && githubAccount.importAddress">
                    <Button variant="primary" data-add-repository :disabled="repository === null" @click="addRepository"
                        >Add project</Button
                    >
                </template>
            </template>
        </template>
    </Dialog>
</template>
