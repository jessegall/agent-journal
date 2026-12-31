<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import type { CodePlace } from "@components/code/codePlace";
import EmptyState from "@components/feedback/EmptyState.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { PHONE_WIDTH } from "@shared/useMediaMatch";
import type { CodePageLayout } from "@generated/types/code";
import EditorFrame from "../../components/frame/EditorFrame.vue";
import FolderChoice from "../../components/frame/FolderChoice.vue";
import type { EditorPanel } from "../../components/frame/editorPanel";
import PanelsMenu from "../../components/frame/PanelsMenu.vue";
import FileStatus from "../../components/file/FileStatus.vue";
import FileTabs from "../../components/file/FileTabs.vue";
import OpenFile from "../../components/file/OpenFile.vue";
import FileTree from "../../components/files/FileTree.vue";
import { useEditorLayout } from "../../composables/useEditorLayout";
import { useOpenFiles } from "../../composables/useOpenFiles";
import { useProjectFiles } from "../../composables/useProjectFiles";
import { isPanelShown, withPanelPressed } from "../../editorLayout";
import { foldersAbove } from "../../fileTree";

/**
 * The editor of a project on the whole screen: its files at the side, the open ones in tabs, and one way back.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<CodePageLayout, "place" | "project">>();

defineOptions({
    inheritAttrs: false,
});

const FILES = "files";

const PANELS: EditorPanel[] = [
    { key: FILES, place: "left", label: translate("code.frontend.files.label"), icon: "folder" },
];

const FIRST_PLACE: CodePlace = { line: 1, column: 1 };
const FILES_KEY = props.project?.filesKey ?? null;

// ----------[ State ]----------

const cursor = ref(FIRST_PLACE);

// ----------[ Composables ]----------

const { layout, reset } = useEditorLayout(PANELS);

const { tabs, folders, current, open, close, closeOthers, closeAll, move, toggleFolder } = useOpenFiles(
    FILES_KEY,
    props.place.address,
);

const { folder, file, ask } = useProjectFiles(FILES_KEY);

// ----------[ Computed ]----------

const answer = computed(() => (current.value === null ? undefined : file(current.value)));
const text = computed(() => answer.value?.file?.text ?? null);
const shownFolder = computed(() => props.place.folders.find(({ isShown }) => isShown));
const otherFolder = computed(() => props.place.folders.find(({ isShown }) => !isShown));

// ----------[ Watchers ]----------

watch(folders, askOpened, { immediate: true });
watch(current, readCurrent, { immediate: true });

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (current.value !== null) showCodeOnPhone();
});

// ----------[ Methods ]----------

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

function toggle(path: string): void {
    const isOpening = !folders.value.includes(path);

    toggleFolder(path);

    if (isOpening) askFolders(folders.value.filter((below) => below.startsWith(`${path}/`)));
}

function openFromTree(path: string): void {
    open(path);
    showCodeOnPhone();
}

/** Takes the files away from the code on a screen that shows only one of the two. */
function showCodeOnPhone(): void {
    if (window.matchMedia(PHONE_WIDTH).matches && isPanelShown(layout.value, FILES)) {
        layout.value = withPanelPressed(layout.value, FILES);
    }
}
</script>

<template>
    <EditorFrame v-model="layout" :panels="PANELS" @reset="reset">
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
            <PanelsMenu
                :layout="layout"
                :panels="PANELS"
                @press="(panel) => (layout = withPanelPressed(layout, panel))"
                @reset="reset"
            />
        </template>
        <template #panel>
            <template v-if="project">
                <FileTree
                    :folders="folders"
                    :current="current"
                    :read="folder"
                    :other-folder="otherFolder"
                    @toggle="toggle"
                    @open="openFromTree"
                    @retry="(path) => askFolders([path])"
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
        <div class="flex h-full min-h-0 flex-col">
            <template v-if="tabs.length > 0">
                <FileTabs
                    :paths="tabs"
                    :current="current"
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
                        @place="(place) => (cursor = place)"
                        @retry="readCurrent"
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
</template>
