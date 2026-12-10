<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useIssuedCommand } from "@shared/issuedCommand";
import type { Page } from "@inertiajs/core";
import type { ConfirmedProjectExport } from "@generated/types/core";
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
import MarkedResourceItem from "@components/list/MarkedResourceItem.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import RepositoryImport from "./RepositoryImport.vue";
import NameBlock from "@components/Text/NameBlock.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Stack from "@components/layout/Stack.vue";
import { sendPageAction } from "@shared/pageActions";
import { PROJECT_READER_PROPS } from "@shared/projectReaderProps";
import { useAppContext } from "@shared/appContext";
import type { ListPageItemData, ProjectExportAttemptData, ProjectExportListItemData } from "@shared/CoreTypes";
import { connect, folderAttempts } from "@generated/routes/connections/projects";
import {
    cancel as cancelAttempt,
    confirm as confirmAttempt,
} from "@generated/routes/connections/projects/folder-attempts";
import FolderReportLine from "./FolderReportLine.vue";
import GithubWay from "./GithubWay.vue";
import LinkProjectWays from "./LinkProjectWays.vue";
import type { RepositoryAccountData } from "@shared/CoreTypes";
import type { RepositoryData } from "@generated/types/connections";
import type { LinkWay } from "./projectWays";
import HintText from "@components/Text/HintText.vue";
import PanelPending from "./PanelPending.vue";
import { usePanelVisit } from "@shared/usePanelVisit";

/**
 * Add project, as the setups design draws it: one card per way in, each on its own screen, and the project it
 * connected shown at the end. A local project, or a folder of this machine while the system bridge is off, is added
 * by one command run in its folder, which reports the folder's real path for the owner to confirm. A host that has
 * not loaded the folders or the account leaves them out: the dialog reads each when its way is entered.
 */
const props = withDefaults(
    defineProps<{
        exports?: ProjectExportListItemData[];
        attempt: ProjectExportAttemptData | null;
        availability?: string | null;
        githubAccount?: RepositoryAccountData;
        refreshProps?: string[];
        openLabel?: string;
    }>(),
    {
        exports: undefined,
        availability: undefined,
        githubAccount: undefined,
        refreshProps: () => [],
        openLabel: undefined,
    },
);
const folders = usePanelVisit(["exportItems"]);
const connection = usePanelVisit(["githubAccount"]);
const importing = usePanelVisit(["exportAttempt", "exportAvailability"]);
/** The id of the request whose listener this page holds; none while no request is shown. */
const followedAttempt = ref<string | null>(null);
const { installation } = useAppContext();
/** Folders on this machine can be linked only when the journal runs on it. */
const isLocalInstallation = computed(() => !installation.value.isHosted);
const labels = computed(() => installation.value.projectConnection);
const words = computed(() => labels.value.dialog);
const connecting = ref(false);
const emit = defineEmits<{ linked: [folderId: string] }>();

const isOpen = ref(false);
const selected = ref<LinkWay | null>(null);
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
    const attempt = props.githubAccount?.latestImport;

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
        showConnected(attempt.folder, { name: repository.value.fullName, line: words.value.clonedLine });
    }
});
/** Picking a repository row clones it into a new project at once. */
watch(repository, (picked) => {
    if (picked !== null && !isImportShown.value) addRepository();
});
const title = computed(() => {
    if (connected.value !== null) return words.value.connectedTitle;
    if (isImportShown.value) return `${words.value.addingTitle} ${repository.value?.fullName.split("/").at(-1) ?? words.value.repositoryWord}`;
    if (selected.value === "repository" && props.githubAccount?.isConnected) return words.value.chooseRepositoryTitle;

    return selected.value === null ? labels.value.heading : labels.value[selected.value].heading;
});
const canGoBack = computed(() => selected.value !== null && connected.value === null && !isImportShown.value);
/** The folders the agent daemon holds that are no project yet, ready to connect. */
const listed = computed(() => (props.exports ?? []).filter((folder) => folder.isBound && folder.status === null));
const isReported = computed(() => props.attempt?.status === "reported");
const hasEnded = computed(() => issued.value !== null && sawAttempt.value && props.attempt === null);
const isWaiting = computed(() => issued.value !== null && !isReported.value && !hasEnded.value);
watch(
    () => props.attempt,
    (attempt) => {
        if (attempt !== null && attempt.id === issued.value?.attemptId) sawAttempt.value = true;
    },
);
watch(importing.state, (state) => {
    if (state === "shown") sawAttempt.value = true;
});
/** A request that ended or was replaced keeps its listener until a full replacement of the page drops it. */
watch(
    () => props.attempt?.id ?? null,
    (id) => {
        if (followedAttempt.value === null) {
            followedAttempt.value = id;

            return;
        }

        if (id !== followedAttempt.value) attemptEnded();
    },
    { immediate: true },
);
/** The owner-scoped availability names the open request: a different one ends the followed request. */
watch(
    () => props.availability,
    (available) => {
        if (available === undefined) return;

        if (followedAttempt.value !== null && available !== followedAttempt.value) {
            attemptEnded();

            return;
        }

        if (followedAttempt.value === null && available !== null && isOpen.value) importing.open();
    },
);
/** The folder way, once its folders are read, goes straight to the command when no folder waits. */
watch(folders.state, (state) => {
    if (state === "shown" && selected.value === "folder" && listed.value.length === 0) void issueCommand(null);
});

function attemptEnded(): void {
    followedAttempt.value = null;
    router.visit(window.location.href, { replace: true, preserveScroll: true });
}

function open(): void {
    notice.value = null;
    connected.value = null;
    isOpen.value = true;
}

defineExpose({ open });

function close(): void {
    isOpen.value = false;
}

function continueWith(selectedWay: LinkWay | null): void {
    if (selectedWay === null || issuing.processing) return;

    selected.value = selectedWay;
    notice.value = null;

    if (selectedWay === "folder" && props.exports === undefined) {
        folders.open();

        return;
    }

    if (selectedWay === "repository" && props.githubAccount === undefined) connection.open();
    if (selectedWay === "cli" || (selectedWay === "folder" && listed.value.length === 0)) void issueCommand(null);
}

/** Asks for a command over its own no-store request, never a page visit; a new command replaces any earlier one. */
async function issueCommand(folderName: string | null): Promise<void> {
    issuing.folderName = folderName;

    const isIssued = await issue(folderAttempts().url, followCommand);

    if (!isIssued) {
        notice.value = words.value.commandRefused;
        selected.value = null;
    }
}

function followCommand(): void {
    sawAttempt.value = false;
    importing.open();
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
                    "results", "selectedKey",
                    ...PROJECT_READER_PROPS,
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
    const address = props.githubAccount?.importAddress;
    if (repository.value === null || !address) return;

    const data = { repositoryId: repository.value.id, fullName: repository.value.fullName };
    const last = props.githubAccount?.latestImport;
    replacedImport.value = last && last.hasEnded ? last.id : null;
    isImportShown.value = true;
    router.post(address, data, {
        only: ["projects", "exportItems", "githubAccount", "results", "selectedKey", ...PROJECT_READER_PROPS, ...props.refreshProps],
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
            only: ["githubAccount", "results", "selectedKey", "exportItems"],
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
    selected.value = null;
    notice.value = null;
}

function finishLink(page: Page): void {
    const confirmation = page.flash.confirmedProjectExport as ConfirmedProjectExport | undefined;
    const id = confirmation?.projectId ?? confirmation?.exportKey;
    issued.value = null;
    sawAttempt.value = false;

    if (typeof id === "string" && linking.value !== null) {
        showConnected(id, linking.value);

        return;
    }

    selected.value = null;
    close();
}

function connectFolder(folder: ProjectExportListItemData): void {
    const data = { exportId: folder.id, label: folder.id };
    connecting.value = true;
    sendPageAction(connect(), data, {
        only: ["projects", "exportItems", "results", "selectedKey", ...PROJECT_READER_PROPS, ...props.refreshProps],
        onSuccess: () => showConnected(folder.id, { name: folder.name, line: folder.machinePath }),
        onError: showRefusal,
        onFinish: () => (connecting.value = false),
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
    selected.value = null;
}
</script>

<template>
    <Dialog v-if="isOpen" :open="isOpen" :title="title" size="lg" @close="close">
        <template #header>
            <DialogHeader :title="title" @close="close">
                <template v-if="canGoBack" #leading>
                    <IconButton icon="chevron-back" :label="words.back" :tooltip="false" data-way-back @click="chooseAgain" />
                </template>
            </DialogHeader>
        </template>
        <Stack gap="wide" data-add-project-dialog>
            <template v-if="notice !== null">
                <p role="status" class="text-small text-text-3" data-add-project-notice>{{ notice }}</p>
            </template>
            <template v-if="connected !== null">
                <p class="text-small text-text-2">{{ words.connectedLine }}</p>
                <BoxedList :items="[connected.item]" :key-of="(item) => item.key" data-connected-project>
                    <template #default="{ item }"><MarkedResourceItem :item="item" :done-label="words.connectedMark" /></template>
                </BoxedList>
            </template>
            <template v-else-if="isImportShown">
                <template v-if="clone"><RepositoryImport :attempt="clone" /></template>
                <template v-else><InlineLoading>{{ words.cloneStarting }}</InlineLoading></template>
            </template>
            <template v-else-if="connecting">
                <InlineLoading data-connecting-folder>{{ labels.connectingFolder }}</InlineLoading>
            </template>
            <template v-else-if="isReported && attempt !== null">
                <Stack data-confirm-folder>
                    <Card tone="plain" radius="field">
                        <NameBlock tight mono>
                            <template #title>{{ attempt.folderName ?? words.reportedFolder }}</template>
                            <template #subline>
                                <span data-reported-path>
                                    <template v-if="attempt.hostMachineName">{{ attempt.hostMachineName }} · </template
                                    >{{ attempt.reportedPath }}
                                </span>
                            </template>
                        </NameBlock>
                    </Card>
                    <template v-if="attempt.hostMachineName">
                        <HintText>{{ words.confirmRemoteHint.replace(":machine", attempt.hostMachineName) }}</HintText>
                    </template>
                    <template v-else>
                        <HintText>{{ words.confirmHint }}</HintText>
                    </template>
                </Stack>
            </template>
            <template v-else-if="isWaiting && issued !== null">
                <NumberedSteps v-if="selected === 'cli'" :steps="labels.instructions" />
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
                    <h3 class="font-semibold">{{ words.endedTitle }}</h3>
                    <OutcomeText>{{ words.endedLine }}</OutcomeText>
                </CenteredState>
            </template>
            <template v-else-if="issuing.processing">
                <InlineLoading>{{ words.commandMaking }}</InlineLoading>
            </template>
            <template v-else-if="selected === 'repository' && githubAccount === undefined">
                <PanelPending :state="connection.state.value" @retry="connection.retry" />
            </template>
            <template v-else-if="selected === 'folder' && exports === undefined">
                <PanelPending :state="folders.state.value" @retry="folders.retry" />
            </template>
            <template v-else-if="selected === 'repository' && githubAccount !== undefined">
                <GithubWay v-model="repository" :account="githubAccount" @cli="continueWith('cli')">
                    <template #heading><p class="text-small text-text-2">{{ words.waysLine }}</p></template>
                </GithubWay>
            </template>
            <template v-else-if="selected === 'folder' && listed.length">
                    <Stack gap="tight" data-listed-folders>
                        <GroupLabel>{{ words.listedLabel }}</GroupLabel>
                        <div class="flex flex-wrap gap-2">
                            <template v-for="folder in listed" :key="folder.id">
                                <Button size="small" variant="bordered" @click="connectFolder(folder)">{{
                                    folder.id
                                }}</Button>
                            </template>
                        </div>
                    </Stack>
            </template>
            <template v-else>
                <LinkProjectWays :is-local-installation="isLocalInstallation" :labels="labels" @open="continueWith" />
            </template>
        </Stack>
        <template #footer>
            <template v-if="connected !== null">
                <Button variant="ghost" data-connect-another @click="connectAnother">{{ words.connectAnother }}</Button>
                <Button variant="primary" data-open-connected @click="openConnected">{{ openLabel ?? words.openProject }}</Button>
            </template>
            <template v-else-if="isImportShown">
                <template v-if="clone?.status === 'failed' || clone?.status === 'cancelled'">
                    <Button class="mr-auto" @click="chooseRepositoryAgain">{{ words.chooseAnotherRepository }}</Button>
                    <Button variant="primary" @click="addRepository">{{ words.tryAgain }}</Button>
                </template>
                <template v-else>
                    <template v-if="clone?.stopAddress">
                        <Button variant="danger" class="mr-auto" @click="stopClone">{{ words.stopClone }}</Button>
                    </template>
                    <Button variant="ghost" @click="close">{{ words.close }}</Button>
                </template>
            </template>
            <template v-else-if="isReported">
                <Button variant="ghost" data-choose-again @click="chooseAgain">{{ words.chooseAgain }}</Button>
                <Button variant="primary" data-confirm-folder-submit @click="confirmFolder">{{ words.confirmFolder }}</Button>
            </template>
            <template v-else-if="hasEnded">
                <Button variant="ghost" @click="close">{{ words.close }}</Button>
                <Button variant="primary" @click="continueWith('cli')">{{ words.newCommand }}</Button>
            </template>
            <template v-else-if="isWaiting">
                <Button variant="ghost" data-cancel-command @click="chooseAgain">{{ words.cancel }}</Button>
            </template>
            <template v-else>
                <Button variant="ghost" @click="close">{{ words.cancel }}</Button>
            </template>
        </template>
    </Dialog>
</template>
