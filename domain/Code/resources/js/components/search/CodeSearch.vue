<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import type { ProjectReadRefusal } from "@generated/types/projects";
import CloseButton from "@components/button/CloseButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Input from "@components/form/Input.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SegmentedItem from "@components/tabs/SegmentedItem.vue";
import { MOST_PER_TYPE } from "@shared/spotlightMatches";
import { translate } from "@shared/translate";
import { useFileSearch } from "../../composables/useFileSearch";
import type { SearchTab } from "../../composables/useSearchKeys";
import { fileIconOf, folderOf, nameOf } from "../../fileTree";
import { refusalWords } from "../../refusalWords";
import { fileParts, filesAmong, partsBetween, typedAndLine, type FoundFile } from "../../searchMarks";
import type { SearchAction } from "./searchAction";
import SearchEnding from "./SearchEnding.vue";
import SearchFooter from "./SearchFooter.vue";
import SearchNotice from "./SearchNotice.vue";
import SearchOption from "./SearchOption.vue";
import type { SearchRow, SearchSection } from "./searchRows";
import SearchScope from "./SearchScope.vue";
import SearchSectionRows from "./SearchSectionRows.vue";

/**
 * The search window of the editor, in the look of Spotlight: files by name across the whole project, and what the editor
 * can do. Tab moves through its tabs, Up and Down through the rows and Enter opens one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    filesKey: string | null;
    current: string | null;
    openFiles: string[];
    recent: string[];
    knownFiles: () => string[];
    actions: SearchAction[];
}>();

const emit = defineEmits<{
    open: [path: string, line: number | null];
}>();

const isOpen = defineModel<boolean>("open", { required: true });
const tab = defineModel<SearchTab>("tab", { required: true });

const LIST_ID = `options-${useId()}`;
const TABS: SearchTab[] = ["all", "files", "actions", "text"];
const ITEMS = TABS.map((value) => ({ value, label: translate(`code.frontend.search.${value}`) }));

const PLACEHOLDERS: Record<SearchTab, string> = {
    all: translate("code.frontend.search.label"),
    files: translate("code.frontend.search.file_name"),
    actions: translate("code.frontend.search.action"),
    text: translate("code.frontend.search.text"),
};

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const words = ref("");
const isInFolder = ref(false);
const matchCase = ref(false);
const wholeWords = ref(false);
const ending = ref("");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { files, matches, searched, skipped, more, listed, isSearching, isCut, refusal, search, readMore, retry, stop } =
    useFileSearch(props.filesKey);

// ----------[ Computed ]----------

const typed = computed(() => typedAndLine(words.value));
const near = computed(() => (props.current === null ? null : folderOf(props.current) || null));
const scope = computed(() => (isInFolder.value ? near.value : null));

const query = computed(() => {
    if (tab.value !== "text") return typed.value.query;

    return words.value.trim() === "" ? "" : words.value;
});

const searchesFiles = computed(() => tab.value !== "actions" && query.value !== "");
const isNotAble = computed(() => refusal.value === "not_able");

const isRefused = computed(
    () => searchesFiles.value && refusal.value !== null && !(isNotAble.value && tab.value !== "text"),
);

const found = computed<FoundFile[]>(() => {
    if (!isNotAble.value) return files.value;

    const inScope = props.knownFiles().filter((path) => scope.value === null || path.startsWith(`${scope.value}/`));

    return filesAmong(inScope, typed.value.query);
});

const actionRows = computed<SearchRow[]>(() => {
    const wanted = words.value.trim().toLowerCase();

    return props.actions
        .filter((action) => action.label.toLowerCase().includes(wanted))
        .map((action) => ({
            name: action.label,
            icon: "command",
            keys: action.keys,
            path: null,
            choose: () => run(action),
        }));
});

const recentRows = computed<SearchRow[]>(() => {
    const open = props.openFiles.filter((path) => !props.recent.includes(path));

    return [...props.recent, ...open]
        .filter((path) => path !== props.current)
        .map((path) => fileRow({ path, marks: [] }));
});

const lineRows = computed<SearchRow[]>(() => {
    const { query, line } = typed.value;

    if (query !== "" || line === null || props.current === null) return [];

    return [fileRow({ path: props.current, marks: [] })];
});

const textRows = computed<SearchRow[]>(() =>
    matches.value.map(({ path, line, text, marks }) => ({
        name: text,
        parts: partsBetween(text, marks),
        icon: fileIconOf(nameOf(path)),
        place: `${nameOf(path)}:${line}`,
        isCode: true,
        path,
        line,
        choose: () => openFile(path, line),
    })),
);

const sections = computed<SearchSection[]>(() => {
    const unlabelled = (rows: SearchRow[]): SearchSection => ({ title: null, more: 0, rows });
    const titled = (title: string, rows: SearchRow[], hidden = 0): SearchSection => ({ title, more: hidden, rows });

    if (tab.value === "actions") return [unlabelled(actionRows.value)];
    if (tab.value === "text") return [unlabelled(textRows.value)];

    if (lineRows.value.length > 0) return [unlabelled(lineRows.value)];

    if (words.value.trim() === "") {
        const recent = titled(translate("code.frontend.search.recent"), recentRows.value);

        return tab.value === "all"
            ? [recent, titled(translate("code.frontend.search.actions"), actionRows.value)]
            : [recent];
    }

    const rows = found.value.map((file) => fileRow(file));
    const unread = isNotAble.value ? 0 : more.value;

    if (tab.value === "files") return [{ title: null, more: unread, rows }];

    const hidden = Math.max(0, rows.length - MOST_PER_TYPE) + unread;

    return [
        titled(translate("code.frontend.search.files"), rows.slice(0, MOST_PER_TYPE), hidden),
        titled(translate("code.frontend.search.actions"), actionRows.value.slice(0, MOST_PER_TYPE)),
        unlabelled([findRow()]),
    ];
});

const shown = computed(() => {
    return isRefused.value ? [] : sections.value.filter((section) => section.rows.length > 0);
});

const rows = computed(() => shown.value.flatMap((section) => section.rows));
const activeRow = computed(() => rows.value.find((_, index) => rowId(index) === activeId.value) ?? null);
const hasScope = computed(() => tab.value !== "actions" && near.value !== null);

const notice = computed(() => {
    if (isRefused.value && refusal.value !== null) return refusedNotice(refusal.value);
    if (rows.value.length > 0 || isSearching.value) return null;
    if (words.value.trim() !== "") return nothingFound();
    if (tab.value === "files") return { title: translate("code.frontend.search.type_file_name") };
    if (tab.value === "text") return { title: translate("code.frontend.search.type_text") };

    return null;
});

const status = computed(() => {
    if (!searchesFiles.value) return null;
    if (tab.value === "text") return textStatus();
    if (isNotAble.value) return translate("code.frontend.search.open_folders_only");

    if (isSearching.value && listed.value > 0) {
        return translate("code.frontend.search.reading", { count: listed.value.toLocaleString("en") });
    }

    return isCut.value ? translate("code.frontend.search.skipped") : null;
});

// ----------[ Watchers ]----------

watch([words, tab, scope, isOpen, matchCase, wholeWords, ending], ask);
watch([words, tab, () => rows.value[0]?.path], () => void nextTick(activateFirst));

watch(isOpen, (open) => {
    if (open) return;

    words.value = "";
    isInFolder.value = false;
    ending.value = "";
});

// ----------[ Methods ]----------

function ask(): void {
    if (!isOpen.value || !searchesFiles.value) {
        stop();

        return;
    }

    const wanted = { query: query.value, folder: scope.value, near: near.value, recent: props.recent };
    const asText = {
        ...wanted,
        text: true,
        matchCase: matchCase.value,
        wholeWords: wholeWords.value,
        ending: ending.value,
    };

    search(tab.value === "text" ? asText : wanted);
}

function findRow(): SearchRow {
    const typedWords = words.value.trim();

    return {
        name: translate("code.frontend.search.find_words", { words: typedWords }),
        icon: "search",
        keys: props.actions.find((action) => action.in === "text")?.keys,
        path: null,
        choose: () => (tab.value = "text"),
    };
}

function fileRow(file: FoundFile): SearchRow {
    const { name, folder } = fileParts(file);

    return {
        name: nameOf(file.path),
        parts: name,
        detail: folder,
        icon: fileIconOf(nameOf(file.path)),
        path: file.path,
        choose: () => openFile(file.path),
    };
}

function openFile(path: string, line: number | null = typed.value.line): void {
    isOpen.value = false;
    emit("open", path, line);
}

function run(action: SearchAction): void {
    if (action.types !== undefined) {
        tab.value = action.in ?? "files";
        words.value = action.types;

        return;
    }

    isOpen.value = false;
    void nextTick(() => action.run?.());
}

function rowId(index: number): string {
    return `${LIST_ID}-${index}`;
}

function startOf(section: number): number {
    return shown.value.slice(0, section).reduce((count, { rows: before }) => count + before.length, 0);
}

function activateFirst(): void {
    activeId.value = rows.value.length > 0 ? rowId(0) : null;
}

function showMore(): void {
    if (tab.value === "all") tab.value = "files";
    else readMore();
}

function act(): void {
    if (isInFolder.value && refusal.value === null) isInFolder.value = false;
    else retry();
}

function refusedNotice(reason: ProjectReadRefusal) {
    const { title, text, details, icon } = refusalWords(reason, "file");
    const action = reason === "preparing" ? null : translate("code.frontend.search.try_again");

    return { title, text: text ?? details, icon, action };
}

function nothingFound() {
    const title = translate(
        tab.value === "actions" ? "code.frontend.search.no_actions" : "code.frontend.search.no_files",
    );

    return { title, action: isInFolder.value ? translate("code.frontend.search.clear_filters") : null };
}

function pillOf({ value }: { value: SearchTab }): string {
    const look = value === tab.value ? "bg-sel font-medium text-text" : "text-text-2 hover:bg-hover hover:text-text";

    return `h-7 cursor-pointer rounded-lg px-2.5 text-field ${look}`;
}

function textStatus(): string | null {
    if (isSearching.value && listed.value > 0) {
        const counts = { searched: searched.value.toLocaleString("en"), total: listed.value.toLocaleString("en") };

        return translate("code.frontend.search.searching", counts);
    }

    if (skipped.value > 0) return translate("code.frontend.search.files_skipped", { count: skipped.value });

    return isCut.value ? translate("code.frontend.search.skipped") : null;
}

function press(event: KeyboardEvent): void {
    if (event.key === "Tab") {
        moveTab(event);

        return;
    }

    if (["ArrowDown", "ArrowUp", "Enter"].includes(event.key)) list.value?.controlKeys(event);
}

function moveTab(event: KeyboardEvent): void {
    const isFromField = event.target instanceof Element && event.target.matches("[data-search-input]");
    const next = TABS[TABS.indexOf(tab.value) + (event.shiftKey ? -1 : 1)];

    if (!isFromField || next === undefined) return;

    event.preventDefault();
    event.stopPropagation();
    tab.value = next;
}
</script>

<template>
    <Dialog
        :open="isOpen"
        :title="translate('code.frontend.search.label')"
        :header="false"
        size="lg"
        initial-focus="[data-search-input]"
        @close="isOpen = false"
    >
        <div
            class="flex h-[min(608px,calc(100dvh-160px))] flex-col max-[759px]:h-[75dvh]"
            data-code-search
            @keydown="press"
        >
            <div class="flex flex-none items-center gap-2 border-b border-line px-2 py-1.5 max-[759px]:order-2">
                <SegmentedControl v-model="tab" bare :label="translate('code.frontend.search.label')" :items="ITEMS">
                    <template #items>
                        <SegmentedItem
                            v-for="item in ITEMS"
                            :key="item.value"
                            bare
                            :value="item.value"
                            :class="pillOf(item)"
                        >
                            {{ item.label }}
                        </SegmentedItem>
                    </template>
                </SegmentedControl>
                <span class="flex-1" />
                <template v-if="tab === 'text'">
                    <SearchEnding v-model="ending" />
                </template>
                <template v-if="hasScope">
                    <SearchScope v-model="isInFolder" />
                </template>
                <CloseButton :label="translate('code.frontend.search.close')" @click="isOpen = false" />
            </div>
            <div class="flex flex-none items-center gap-2 border-b border-line px-4 max-[759px]:order-1">
                <Icon name="search" :size="16" class="flex-none text-text-3" />
                <Input
                    v-model="words"
                    bare
                    data-search-input
                    type="search"
                    autocomplete="off"
                    :aria-label="PLACEHOLDERS[tab]"
                    :aria-controls="LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="PLACEHOLDERS[tab]"
                    class="h-12 min-w-0 flex-1 text-title"
                />
                <template v-if="tab === 'text'">
                    <SearchOption v-model="matchCase" :label="translate('code.frontend.search.match_case')">
                        <span class="px-1.5">{{ translate("code.frontend.search.match_case_mark") }}</span>
                    </SearchOption>
                    <SearchOption v-model="wholeWords" :label="translate('code.frontend.search.whole_words')">
                        <span class="px-1.5 underline">{{ translate("code.frontend.search.whole_words_mark") }}</span>
                    </SearchOption>
                </template>
            </div>
            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto max-[759px]:order-3">
                <template v-if="notice">
                    <SearchNotice v-bind="notice" @act="act" />
                </template>
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    :label="translate('code.frontend.search.label')"
                    :aria-busy="isSearching"
                    class="flex flex-none flex-col p-2"
                >
                    <SearchSectionRows
                        v-for="(section, at) in shown"
                        :key="section.title ?? at"
                        :section="section"
                        :list-id="LIST_ID"
                        :from="startOf(at)"
                        :active-id="activeId"
                        @more="showMore"
                        @hover="(id) => (activeId = id)"
                    />
                </ListBox>
            </div>
            <div class="contents max-[759px]:block max-[759px]:order-4">
                <SearchFooter :status="status" :row="activeRow" />
            </div>
        </div>
    </Dialog>
</template>
