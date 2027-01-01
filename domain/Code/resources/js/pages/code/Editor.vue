<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch, shallowRef } from "vue";
import { ChatChooser } from "@domain/chat/exports/ChatChooser";
import { offerToChat } from "@domain/chat/exports/offerToChat";
import type { CodeLookup, CodePlace } from "@components/code/codePlace";
import EmptyState from "@components/feedback/EmptyState.vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { keyLabel } from "@shared/keyLabel";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { PHONE_WIDTH } from "@shared/useMediaMatch";
import type { CodePageLayout, CodeTabChoice } from "@generated/types/code";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { linesInAddress } from "../../codeLines";
import CodeSearch from "../../components/search/CodeSearch.vue";
import UsagesCard from "../../components/usages/UsagesCard.vue";
import type { SearchAction } from "../../components/search/searchAction";
import EditorChatName from "../../components/chat/EditorChatName.vue";
import EditorChatPanel from "../../components/chat/EditorChatPanel.vue";
import EditorFrame from "../../components/frame/EditorFrame.vue";
import FolderChoice from "../../components/frame/FolderChoice.vue";
import type { EditorPanel } from "../../components/frame/editorPanel";
import PanelsMenu from "../../components/frame/PanelsMenu.vue";
import FileStatus from "../../components/file/FileStatus.vue";
import FileTabs from "../../components/file/FileTabs.vue";
import OpenFile from "../../components/file/OpenFile.vue";
import FileTree from "../../components/files/FileTree.vue";
import { useEditorChat } from "../../composables/useEditorChat";
import { useEditorLayout } from "../../composables/useEditorLayout";
import type { AskedName } from "../../composables/useUsages";
import { useOpenFiles } from "../../composables/useOpenFiles";
import { useProjectFiles } from "../../composables/useProjectFiles";
import { useRecentFiles } from "../../composables/useRecentFiles";
import { useSearchKeys, type SearchTab } from "../../composables/useSearchKeys";
import { isPanelShown, withPanelPressed } from "../../editorLayout";
import { foldersAbove, treeLines } from "../../fileTree";

/**
 * The editor of a project on the whole screen: its files at the side, the open ones in tabs, and one way back. A tab's
 * "Show in files" opens its file, which marks it in the tree.
 */

// ----------[ Types ]----------

type Shown = "place" | "project" | "hasProgram" | "readLimits" | "chatPlace" | "wordsOffers" | "comments" | "tabMenu";
type Props = Pick<CodePageLayout, Shown>;

// ----------[ Setup ]----------

const props = defineProps<Props>();

defineOptions({
    inheritAttrs: false,
});

const FILES = "files";
const CHAT = "chat";
const ROOM_FOR_CHAT = 1000;

const ALL_PANELS: EditorPanel[] = [
    { key: FILES, place: "left", label: translate("code.frontend.files.label"), icon: "folder" },
    {
        key: CHAT,
        place: "right",
        label: translate("code.frontend.chat.label"),
        icon: "speech",
        foldedBelow: ROOM_FOR_CHAT,
        hasHead: true,
    },
];

const CHOOSE = translate("code.frontend.chat.choose");
const FIRST_PLACE: CodePlace = { line: 1, column: 1 };
const FILES_KEY = props.project?.filesKey ?? null;

// ----------[ State ]----------

const cursor = ref(FIRST_PLACE);
const focusRequest = ref(0);
const isSearchOpen = ref(false);
const searchTab = ref<SearchTab>("all");
const lookedUp = shallowRef<(AskedName & { x: number; y: number }) | null>(null);

// ----------[ Composables ]----------

const page = usePage();
const { layout, reset } = useEditorLayout(ALL_PANELS);
const { isHelpOpen } = useShellOverlays();

const { tabs, folders, current, open, close, closeOthers, closeLeft, closeRight, closeAll, move, toggleFolder } =
    useOpenFiles(FILES_KEY, props.place.address);

const { folder, file, ask, retry, askUnloadable, keepOnly } = useProjectFiles(FILES_KEY, props.readLimits);

const {
    chosen: chat,
    isChoosing: isChoosingChat,
    change: changeChat,
    choose: chooseChat,
    withChat,
} = useEditorChat(() => props.chatPlace);

const recent = useRecentFiles(FILES_KEY, current);

// ----------[ Computed ]----------

const panels = computed(() => ALL_PANELS.filter(({ key }) => key !== CHAT || props.chatPlace !== null));
const answer = computed(() => (current.value === null ? undefined : file(current.value)));
const text = computed(() => answer.value?.file?.text ?? null);
const shownFolder = computed(() => props.place.folders.find(({ isShown }) => isShown));
const focusLine = computed(() => linesInAddress(page.url)?.firstLine ?? null);
const otherFolder = computed(() => props.place.folders.find(({ isShown }) => !isShown));

const searchActions = computed<SearchAction[]>(() => [
    { label: translate("code.frontend.search.go_to_file"), keys: keyLabel("Ctrl ⇧ O"), types: "" },
    { label: translate("code.frontend.search.go_to_line"), types: ":" },
    { label: translate("code.frontend.search.find_in_files"), keys: keyLabel("Ctrl ⇧ F"), types: "", in: "text" },
    ...panels.value.map(({ key }) => ({
        label: translate(key === CHAT ? "code.frontend.search.toggle_chat" : "code.frontend.search.toggle_files"),
        run: () => (layout.value = withPanelPressed(layout.value, key)),
    })),
    ...tabActions(current.value),
    { label: translate("code.frontend.panels.reset"), run: reset },
    { label: translate("code.frontend.search.shortcuts"), run: () => (isHelpOpen.value = true) },
]);

// ----------[ Watchers ]----------

watch(folders, askOpened, { immediate: true });
watch(current, readCurrent, { immediate: true });
watch(current, readComments);
watch([tabs, folders], () => keepOnly({ files: tabs.value, folders: ["", ...folders.value] }));

watch(
    () => props.hasProgram,
    (isHere) => isHere && askUnloadable(),
);

// ----------[ Lifecycle ]----------

useSearchKeys(openSearch);

onMounted(() => {
    if (current.value !== null) showCodeOnPhone();

    foldOnPhone(CHAT);
});

// ----------[ Methods ]----------

function openSearch(tab: SearchTab): void {
    searchTab.value = tab;
    isSearchOpen.value = true;
}

function tabActions(path: string | null): SearchAction[] {
    if (path === null) return [];

    return [
        { label: translate("code.frontend.search.close_tab"), run: () => close(path) },
        { label: translate("code.frontend.search.close_others"), run: () => closeOthers(path) },
        { label: translate("code.frontend.search.close_all"), run: closeAll },
    ];
}

function knownFiles(): string[] {
    const read = treeLines("", (path) => folders.value.includes(path), folder);
    const inTree = read.flatMap((line) => (line.type === "file" && !line.isPrivate ? [line.path] : []));

    return [...new Set([...tabs.value, ...inTree])];
}

function lookUp({ line, column, x, y }: CodeLookup): void {
    if (/\.(php|[cm]?[jt]s|[jt]sx|vue|cs|py|go|java|rs)$/.test(current.value ?? ""))
        lookedUp.value = { path: current.value!, line, column, x, y };
}

function openFound(path: string, line: number | null): void {
    open(path, line);
    showCodeOnPhone();
}

function isVisible(path: string): boolean {
    return foldersAbove(path).every((above) => above === "" || folders.value.includes(above));
}

function askFolders(paths: string[]): void {
    const visible = paths.filter(isVisible);

    if (visible.length > 0) ask(visible.map((path) => ({ type: "folder", path })));
}

function askOpened(opened: string[], before?: string[]): void {
    askFolders(before === undefined ? ["", ...opened] : opened.filter((path) => !before.includes(path)));
}

function readCurrent(): void {
    cursor.value = FIRST_PLACE;

    if (current.value !== null) ask([{ type: "file", path: current.value }]);
}

function readComments(path: string | null): void {
    if (path !== null) reloadProps({ only: ["comments"] });
}

function retryFolder(path: string): void {
    retry([{ type: "folder", path }]);
}

function retryCurrent(): void {
    cursor.value = FIRST_PLACE;

    if (current.value !== null) retry([{ type: "file", path: current.value }]);
}

function toggle(path: string): void {
    const isOpening = !folders.value.includes(path);

    toggleFolder(path);

    if (isOpening) askFolders(folders.value.filter((below) => below.startsWith(`${path}/`)));
}

function openFromTree(path: string): void {
    open(path);
    showCodeOnPhone();
}

function chooseForTab(path: string, choice: CodeTabChoice): void {
    const choices: Record<CodeTabChoice, () => void> = {
        close: () => close(path),
        closeOthers: () => closeOthers(path),
        closeLeft: () => closeLeft(path),
        closeRight: () => closeRight(path),
        closeAll,
        copyPath: () => void useCopy().copy(path),
        showInFiles: () => showInFiles(path),
    };

    choices[choice]();
}

function showInFiles(path: string): void {
    open(path);

    if (!isPanelShown(layout.value, FILES)) layout.value = withPanelPressed(layout.value, FILES);
}

function say(words: string, asks: boolean): void {
    withChat((chosen) => {
        offerToChat(chosen.inboxId, words);

        if (!isPanelShown(layout.value, CHAT)) layout.value = withPanelPressed(layout.value, CHAT);
        if (asks) focusRequest.value += 1;
    });
}

function showCodeOnPhone(): void {
    foldOnPhone(FILES);
}

function foldOnPhone(panel: string): void {
    if (window.matchMedia(PHONE_WIDTH).matches && isPanelShown(layout.value, panel)) {
        layout.value = withPanelPressed(layout.value, panel);
    }
}
</script>

<template>
    <EditorFrame v-model="layout" :panels="panels" @reset="reset">
        <template #bar>
            <Link
                :href="place.backHref"
                class="flex h-7 flex-none items-center gap-2 rounded-control px-2 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                data-editor-back
            >
                <Icon name="back" :size="14" />
                {{ place.backLabel }}
            </Link>
            <template v-if="project">
                <span class="mx-2 h-5 w-px flex-none bg-line" />
                <span class="flex min-w-0 items-center gap-2">
                    <template v-if="shownFolder">
                        <FolderChoice :shown="shownFolder" :folders="place.folders" />
                    </template>
                    <template v-else>
                        <Icon name="folder" :size="15" class="flex-none text-text-3" />
                        <h1 class="m-0 truncate text-body font-medium">{{ project.name }}</h1>
                    </template>
                    <template v-if="project.branch">
                        <span class="truncate text-text-3 max-[760px]:hidden">{{ project.branch }}</span>
                    </template>
                </span>
            </template>
            <span class="flex-1" />
            <template v-if="project">
                <BaseButton
                    class="flex h-7 flex-none cursor-pointer items-center gap-2 rounded-control border border-line px-2 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                    :aria-label="translate('code.frontend.search.label')"
                    data-editor-search
                    @click="openSearch('all')"
                >
                    <Icon name="search" :size="14" />
                    <span class="max-[760px]:hidden">{{ translate("code.frontend.search.label") }}</span>
                    <KeyboardKey variant="lined" decorative class="max-[760px]:hidden">⇧⇧</KeyboardKey>
                </BaseButton>
            </template>
            <template v-if="chatPlace && isChoosingChat">
                <ChatChooser
                    :label="CHOOSE"
                    :has-new-chat="false"
                    :withheld-keys="chatPlace.sharedIds"
                    @open="chooseChat"
                    @close="isChoosingChat = false"
                />
            </template>
            <PanelsMenu
                :layout="layout"
                :panels="panels"
                @press="(panel) => (layout = withPanelPressed(layout, panel))"
                @reset="reset"
            />
        </template>
        <template #head>
            <EditorChatName :label="chat?.label ?? null" @change="changeChat" />
        </template>
        <template #panel="{ panel }">
            <template v-if="panel === CHAT && chatPlace">
                <EditorChatPanel
                    :chat="chat"
                    :new-chat-href="chatPlace.newChatHref"
                    :focus-request="focusRequest"
                    @change="changeChat"
                />
            </template>
            <template v-else>
                <template v-if="project">
                    <FileTree
                        :folders="folders"
                        :current="current"
                        :read="folder"
                        :other-folder="otherFolder"
                        @toggle="toggle"
                        @open="openFromTree"
                        @retry="retryFolder"
                    />
                </template>
                <template v-else>
                    <EmptyState
                        density="panel"
                        icon="folder"
                        :title="translate('code.frontend.files.without_project')"
                        :text="translate('code.frontend.files.without_project_text')"
                    />
                </template>
            </template>
        </template>
        <div class="flex h-full min-h-0 flex-col">
            <template v-if="tabs.length > 0">
                <FileTabs
                    :paths="tabs"
                    :current="current"
                    :tab-menu="tabMenu"
                    @choose="chooseForTab"
                    @open="open"
                    @close="close"
                    @close-others="closeOthers"
                    @close-all="closeAll"
                    @move="move"
                />
            </template>
            <div class="min-h-0 flex-1">
                <template v-if="project && current !== null">
                    <OpenFile
                        :key="current"
                        :path="current"
                        :answer="answer"
                        :address="place.address"
                        :quote-source="place.quoteSource"
                        :focus-line="focusLine"
                        :offers="wordsOffers"
                        :comments="comments"
                        :chat="chat"
                        :send-href="chatPlace?.sendHref ?? null"
                        :with-chat="withChat"
                        :say="say"
                        @place="(place) => (cursor = place)"
                        @lookup="lookUp"
                        @retry="retryCurrent"
                    />
                </template>
                <template v-else-if="project">
                    <div class="flex h-full items-center justify-center">
                        <EmptyState
                            icon="code"
                            :title="translate('code.frontend.file.choose')"
                            :text="translate('code.frontend.file.choose_text')"
                        />
                    </div>
                </template>
            </div>
        </div>
        <template #status>
            <FileStatus :branch="project?.branch ?? null" :path="current" :text="text" :place="cursor" />
        </template>
    </EditorFrame>
    <template v-if="project">
        <CodeSearch
            v-model:open="isSearchOpen"
            v-model:tab="searchTab"
            :files-key="FILES_KEY"
            :current="current"
            :open-files="tabs"
            :recent="recent"
            :known-files="knownFiles"
            :actions="searchActions"
            @open="openFound"
        />
        <UsagesCard :files-key="FILES_KEY" :asked="lookedUp" @open="openFound" @close="lookedUp = null" />
    </template>
</template>
