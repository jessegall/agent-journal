<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useIssuedCommand } from "@shared/issuedCommand";
import type { Page } from "@inertiajs/core";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import BoxedList from "@components/list/BoxedList.vue";
import Card from "@components/layout/Card.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import LocalFolderPicker from "./LocalFolderPicker.vue";
import RepositoryImport from "./RepositoryImport.vue";
import NameBlock from "@components/Text/NameBlock.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Stack from "@components/layout/Stack.vue";
import { sendPageAction } from "@shared/pageActions";
import { useAppContext } from "@shared/appContext";
import type { ListPageItemData, ProjectExportAttemptData, ProjectExportListItemData } from "@shared/CoreTypes";
import { connect, folderAttempts } from "@generated/routes/connections/projects";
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
import { localProjectSteps, projectWays, type LinkWay } from "./projectWays";
import HintText from "@components/Text/HintText.vue";

/**
 * Add project, as the setups design draws it: one card per way in, each way its own screen with a way back in the
 * header, and the project it connected shown at the end to open. A local project is added by one command run in its
 * folder, which reports the folder's real path for the owner to confirm.
 */
const props = withDefaults(
    defineProps<{
        exports: ProjectExportListItemData[];
        attempt: ProjectExportAttemptData | null;
        githubAccount: RepositoryAccountData;
        search?: FolderSearchData | null;
        refreshProps?: string[];
        openLabel?: string;
    }>(),
    { refreshProps: () => [], openLabel: "Open project" },
);
const { installation } = useAppContext();
/** Folders on this machine can be linked only when the journal runs on it. */
const isLocalInstallation = computed(() => !installation.value.isHosted);
const emit = defineEmits<{ linked: [folderId: string] }>();

const isOpen = ref(false);
const chosen = ref<LinkWay | null>(null);
const sawAttempt = ref(false);
/** The repository picked on the GitHub screen, which Add project clones into a new project. */
const repository = ref<RepositoryData | null>(null);
const { issued, issuing, issue } = useIssuedCommand({ folderName: null as string | null });
const notice = ref<string | null>(null);
const isImportShown = ref(false);
/** The project this dialog just connected, shown until the owner opens it or connects another. */
const connected = ref<{ folderId: string; item: ListPageItemData } | null>(null);
/** The name and place of the folder being linked, shown once the link is made. */
const linking = ref<{ name: string; line: string } | null>(null);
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
    if (attempt?.status === "cloned" && repository.value !== null) {
        showConnected(attempt.folder, { name: repository.value.fullName, line: "Cloned from GitHub" });
    }
});
/** Picking a repository row clones it into a new project at once. */
watch(repository, (picked) => {
    if (picked !== null && !isImportShown.value) addRepository();
});
const title = computed(() => {
    if (connected.value !== null) return "Project connected";
    if (isImportShown.value) return `Adding ${repository.value?.fullName.split("/").at(-1) ?? "repository"}`;
    if (chosen.value === "repository" && props.githubAccount.isConnected) return "Choose a repository";

    return chosen.value === null ? "Add project" : projectWays[chosen.value].heading;
});
const canGoBack = computed(() => chosen.value !== null && connected.value === null && !isImportShown.value);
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
    connected.value = null;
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

function linkFoundFolder(searchId: string, path: string): void {
    linking.value = { name: folderNameOf(path), line: path };
    sendPageAction(
        confirmSearch(),
        { id: searchId, path },
        {
            only: ["exportItems", "projects", "layout", "target", ...props.refreshProps],
            onSuccess: finishLink,
            onError: showRefusal,
        },
    );
}

/** Asks for a command over its own no-store request, never a page visit; a new command replaces any earlier one. */
async function issueCommand(folderName: string | null): Promise<void> {
    issuing.folderName = folderName;

    const isIssued = await issue(folderAttempts().url, followCommand);

    if (!isIssued) {
        notice.value = "The journal could not make a command: try again.";
        chosen.value = null;
    }
}

function followCommand(): void {
    sawAttempt.value = false;
    router.reload({
        only: ["exportAttempt"],
        preserveErrors: true,
        onSuccess: () => (sawAttempt.value = true),
    });
}

function confirmFolder(): void {
    if (props.attempt !== null) {
        const path = props.attempt.reportedPath ?? "";
        const location = props.attempt.hostMachineName ? `${props.attempt.hostMachineName} · ${path}` : path;
        linking.value = { name: props.attempt.folderName ?? folderNameOf(path), line: location };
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
    issued.value = null;
    sawAttempt.value = false;

    if (typeof id === "string" && linking.value !== null) {
        showConnected(id, linking.value);

        return;
    }

    chosen.value = null;
    close();
}

function connectFolder(folder: ProjectExportListItemData): void {
    const data = { exportId: folder.id, label: folder.id };
    sendPageAction(connect(), data, {
        only: ["projects", "exportItems", "layout", "target", ...props.refreshProps],
        onSuccess: () => showConnected(folder.id, { name: folder.name, line: folder.machinePath }),
    });
}

/** The last part of a folder's path, its name. */
function folderNameOf(path: string): string {
    return path.split("/").filter((segment) => segment !== "").at(-1) ?? path;
}

function showConnected(folderId: string, folder: { name: string; line: string }): void {
    const item = { key: folderId, label: folder.name, line: folder.line, href: null, icon: "folder", mark: null, markLabel: null } as const;
    connected.value = { folderId, item };
    linking.value = null;
}

function openConnected(): void {
    if (connected.value !== null) emit("linked", connected.value.folderId);

    close();
}

function connectAnother(): void {
    connected.value = null;
    isImportShown.value = false;
    repository.value = null;
    chosen.value = null;
}
</script>

<template>
    <Dialog :open="isOpen" :title="title" size="lg" @close="close">
        <template #header>
            <DialogHeader :title="title" @close="close">
                <template v-if="canGoBack" #leading>
                    <IconButton icon="chevron-back" label="Back" :tooltip="false" data-way-back @click="chooseAgain" />
                </template>
            </DialogHeader>
        </template>
        <Stack gap="wide" data-add-project-dialog>
            <template v-if="notice !== null">
                <p role="status" class="text-small text-text-3" data-add-project-notice>{{ notice }}</p>
            </template>
            <template v-if="connected !== null">
                <p class="text-small text-text-2">Agents can now work on it.</p>
                <BoxedList :items="[connected.item]" :key-of="(item) => item.key" data-connected-project>
                    <template #default="{ item }">
                        <span class="flex items-center gap-2.5">
                            <span class="min-w-0 flex-1"><ResourceItem :item="item" /></span>
                            <Icon name="tick" :size="14" class="text-tone-good" aria-label="Connected" />
                        </span>
                    </template>
                </BoxedList>
            </template>
            <template v-else-if="isImportShown">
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
                <NumberedSteps :steps="localProjectSteps" />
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
                <GithubWay v-model="repository" :account="githubAccount" @cli="continueWith('cli')">
                    <template #heading><p class="text-small text-text-2">Choose how to connect.</p></template>
                </GithubWay>
            </template>
            <template v-else-if="chosen === 'folder'">
                <LocalFolderPicker
                    :search="search ?? null"
                    @confirm="linkFoundFolder"
                    @notice="(text) => (notice = text)"
                    @cli="continueWith('cli')"
                />
            </template>
            <template v-else>
                <LinkProjectWays :is-local-installation="isLocalInstallation" @open="continueWith" />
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
            <template v-if="connected !== null">
                <Button variant="ghost" data-connect-another @click="connectAnother">Connect another project</Button>
                <Button variant="primary" data-open-connected @click="openConnected">{{ openLabel }}</Button>
            </template>
            <template v-else-if="isImportShown">
                <template v-if="clone?.status === 'failed' || clone?.status === 'cancelled'">
                    <Button class="mr-auto" @click="chooseRepositoryAgain">Choose another repository</Button>
                    <Button variant="primary" @click="addRepository">Try again</Button>
                </template>
                <template v-else>
                    <template v-if="clone?.stopAddress">
                        <Button variant="danger" class="mr-auto" @click="stopClone">Stop the clone</Button>
                    </template>
                    <Button variant="ghost" @click="close">Close</Button>
                </template>
            </template>
            <template v-else-if="isReported">
                <Button variant="ghost" data-choose-again @click="chooseAgain">Wrong folder? Choose again</Button>
                <Button variant="primary" data-confirm-folder-submit @click="confirmFolder">Confirm folder</Button>
            </template>
            <template v-else-if="hasEnded">
                <Button variant="ghost" @click="close">Close</Button>
                <Button variant="primary" @click="continueWith('cli')">Make a new command</Button>
            </template>
            <template v-else-if="isWaiting">
                <Button variant="ghost" data-cancel-command @click="chooseAgain">Cancel</Button>
            </template>
            <template v-else>
                <Button variant="ghost" @click="close">Cancel</Button>
            </template>
        </template>
    </Dialog>
</template>
