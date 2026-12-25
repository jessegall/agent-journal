<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef } from "vue";
import { router } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import Icon from "@components/icon/Icon.vue";
import { reloadProps } from "@shared/partialReloads";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";
import type { EditedContentsData, EditedPartData } from "@generated/types/books";
import { linesOf, placeBeside, placeUnder, type ContentsLine, type ContentsPlace } from "../../contentsMoves";
import { useContentsDrag } from "../../composables/useContentsDrag";
import ContentsName from "./ContentsName.vue";
import ContentsRow from "./ContentsRow.vue";

/**
 * The contents of a book while somebody changes them: each chapter and page is renamed, moved, added and deleted where it
 * stands, and the last one deleted can be put back. Each change is saved at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editedContents?: EditedContentsData;
}>();

defineOptions({
    inheritAttrs: false,
});

const CHANGED = ["contents", "editedContents", "article", "pageState"];

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const renamedId = ref<string | null>(null);
/** The line a new page is typed under. */
const addedUnder = ref<EditedPartData | null>(null);
const isAddingChapter = ref(false);
const deleted = ref<EditedPartData | null>(null);

// ----------[ Computed ]----------

const chapters = computed(() => props.editedContents?.chapters ?? []);
const lines = computed(() => linesOf(chapters.value));

// ----------[ Composables ]----------

const { moved, above, offset, start } = useContentsDrag(
    () => list.value,
    () => lines.value,
    (line, under) => moveTo(line, placeUnder(chapters.value, line, under)),
);

useShortcuts(translate("core.frontend.shared.shortcuts.this_page"), [
    { keys: ["Alt", "↑"], does: translate("books.frontend.contents.move_up") },
    { keys: ["Alt", "↓"], does: translate("books.frontend.contents.move_down") },
]);

// ----------[ Lifecycle ]----------

onMounted(() => reloadProps({ only: ["editedContents"] }));

// ----------[ Methods ]----------

function save(href: string, values: Record<string, string>, onSuccess?: () => void): void {
    router.post(href, values, {
        only: CHANGED,
        preserveState: true,
        preserveScroll: true,
        showProgress: false,
        onSuccess,
    });
}

function rename(line: ContentsLine, title: string): void {
    renamedId.value = null;

    if (title !== line.part.title) save(line.part.renameHref, { title });
}

function moveTo(line: ContentsLine, place: ContentsPlace | null): void {
    if (place === null || place.previous === line.part.id) return;

    save(line.part.moveHref, {
        ...(place.chapter === undefined ? {} : { chapter: place.chapter }),
        ...(place.previous === null ? {} : { previous: place.previous }),
    });
}

function moveBy(line: ContentsLine, step: -1 | 1): void {
    moveTo(line, placeBeside(chapters.value, line, step));
}

function canMove(line: ContentsLine, step: -1 | 1): boolean {
    return placeBeside(chapters.value, line, step) !== null;
}

function addPage(title: string): void {
    const under = addedUnder.value;

    addedUnder.value = null;
    if (under !== null) save(under.addPageHref, { title });
}

function addChapter(title: string): void {
    isAddingChapter.value = false;
    if (props.editedContents) save(props.editedContents.addChapterHref, { title });
}

function remove({ part }: ContentsLine): void {
    save(part.deleteHref, {}, () => (deleted.value = part));
}

function putBack(): void {
    const part = deleted.value;

    deleted.value = null;
    if (part !== null) save(part.putBackHref, {});
}

/** A new page of a chapter comes after its last one. */
function isAddedAfter({ part, chapter, isChapter }: ContentsLine): boolean {
    if (addedUnder.value === null) return false;
    if (addedUnder.value.id === part.id) return !isChapter || part.pages.length === 0;

    return addedUnder.value.id === chapter.id && chapter.pages.at(-1)?.id === part.id;
}
</script>

<template>
    <div data-contents-editor>
        <template v-if="!editedContents">
            <SkeletonLines :label="translate('core.frontend.reading.loading')" :count="8" />
        </template>
        <template v-else>
            <ul ref="list" class="m-0 list-none p-0">
                <template v-for="line in lines" :key="line.part.id">
                    <ContentsRow
                        :line="line"
                        :is-renamed="renamedId === line.part.id"
                        :is-drop-place="above?.part.id === line.part.id"
                        :drag-offset="moved?.part.id === line.part.id ? offset : null"
                        :can-move-up="canMove(line, -1)"
                        :can-move-down="canMove(line, 1)"
                        @grab="start($event, line)"
                        @start-rename="renamedId = line.part.id"
                        @rename="rename(line, $event)"
                        @cancel-rename="renamedId = null"
                        @move="moveBy(line, $event)"
                        @add-page="addedUnder = line.part"
                        @remove="remove(line)"
                    />
                    <template v-if="isAddedAfter(line)">
                        <li class="flex h-8.75 items-center pr-9 pl-11.5 max-[760px]:h-12" data-new-page>
                            <ContentsName
                                :label="translate('books.frontend.contents.add_page')"
                                :value="translate('books.frontend.contents.new_page')"
                                @keep="addPage"
                                @cancel="addedUnder = null"
                            />
                        </li>
                    </template>
                </template>
            </ul>
            <template v-if="isAddingChapter">
                <div class="mt-2 flex h-9.5 items-center pr-9 pl-6.5" data-new-chapter-name>
                    <ContentsName
                        :label="translate('books.frontend.contents.add_chapter')"
                        :value="translate('books.frontend.contents.new_chapter')"
                        @keep="addChapter"
                        @cancel="isAddingChapter = false"
                    />
                </div>
            </template>
            <template v-else>
                <BaseButton
                    class="mt-2.5 flex h-8 items-center gap-2.5 rounded-control px-1 text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:text-[15px]"
                    data-add-chapter
                    @click="isAddingChapter = true"
                >
                    <Icon name="plus" :size="14" />
                    {{ translate("books.frontend.contents.add_chapter") }}
                </BaseButton>
            </template>
            <template v-if="deleted">
                <div
                    class="sticky bottom-0 mt-4 flex items-center gap-2 rounded-card border border-border-2 bg-raised py-1.5 pr-1.75 pl-3 text-body text-text"
                    role="status"
                    data-contents-deleted
                >
                    <span class="min-w-0 flex-1 truncate">
                        {{ translate("books.frontend.contents.deleted", { title: deleted.title }) }}
                    </span>
                    <SecondaryButton @click="putBack">
                        {{ translate("books.frontend.contents.undo") }}
                    </SecondaryButton>
                </div>
            </template>
        </template>
    </div>
</template>
