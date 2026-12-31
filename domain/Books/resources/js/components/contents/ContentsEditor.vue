<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef } from "vue";
import { useForm } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import Icon from "@components/icon/Icon.vue";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { DeletedEntriesData, DeletedEntryData, EditedContentsData, EditedEntryData } from "@generated/types/books";
import { linesOf, placeBeside, placeUnder, type ContentsLine, type ContentsPlace } from "../../contentsMoves";
import { useContentsDrag } from "../../composables/useContentsDrag";
import ContentsName from "./ContentsName.vue";
import ContentsRow from "./ContentsRow.vue";
import DeletedEntries from "./DeletedEntries.vue";

/**
 * The contents of a book while somebody changes them: each chapter and page is renamed, moved, added and deleted where it
 * stands, and what was deleted can be put back. Each change is saved at once, and a delete asks first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    editedContents?: EditedContentsData;
    deletedEntries?: DeletedEntriesData;
}>();

defineOptions({
    inheritAttrs: false,
});

const CHANGED = ["contents", "editedContents", "article", "pageState"];

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const renamedId = ref<string | null>(null);
const addedUnder = ref<EditedEntryData | null>(null);
const isAddingChapter = ref(false);
const change = useForm({});

// ----------[ Composables ]----------

const { choose } = useHostedActions();

const { moved, above, offset, start } = useContentsDrag(
    () => list.value,
    () => linesOf(chaptersNow()),
    (line, under) => moveTo(line, placeUnder(chaptersNow(), line, under)),
);

// ----------[ Computed ]----------

const chapters = computed(chaptersNow);
const lines = computed(() => linesOf(chapters.value));

// ----------[ Lifecycle ]----------

onMounted(() => reloadProps({ only: ["editedContents"] }));

// ----------[ Methods ]----------

function chaptersNow(): EditedEntryData[] {
    return props.editedContents?.chapters ?? [];
}

function save(href: string, values: Record<string, string>): void {
    change
        .transform(() => values)
        .post(href, {
            only: CHANGED,
            preserveState: true,
            preserveScroll: true,
            showProgress: false,
        });
}

function rename(line: ContentsLine, title: string): void {
    renamedId.value = null;

    if (title !== line.part.title) save(line.part.renameHref, { title });
}

function isRenamed({ part }: ContentsLine): boolean {
    return renamedId.value === part.id;
}

function isDropPlace({ part }: ContentsLine): boolean {
    return above.value?.part.id === part.id;
}

function dragOffsetOf({ part }: ContentsLine): number | null {
    return moved.value?.part.id === part.id ? offset.value : null;
}

function startRename({ part }: ContentsLine): void {
    renamedId.value = part.id;
}

function startPageUnder({ part }: ContentsLine): void {
    addedUnder.value = part;
}

function remove({ part }: ContentsLine): void {
    choose(part.delete);
}

function moveTo(line: ContentsLine, place: ContentsPlace | null): void {
    if (place === null || place.previous === line.part.id) return;

    const moved: { chapter?: string; previous?: string } = {};

    if (place.chapter !== undefined) moved.chapter = place.chapter;

    if (place.previous !== null) moved.previous = place.previous;

    save(line.part.moveHref, moved);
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

function putBack(part: DeletedEntryData): void {
    save(part.putBackHref, {});
}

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
                        :is-renamed="isRenamed(line)"
                        :is-drop-place="isDropPlace(line)"
                        :drag-offset="dragOffsetOf(line)"
                        :can-move-up="canMove(line, -1)"
                        :can-move-down="canMove(line, 1)"
                        @grab="start($event, line)"
                        @start-rename="startRename(line)"
                        @rename="rename(line, $event)"
                        @cancel-rename="renamedId = null"
                        @move="moveBy(line, $event)"
                        @add-page="startPageUnder(line)"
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
            <template v-if="editedContents.deletedCount > 0">
                <DeletedEntries :count="editedContents.deletedCount" :deleted="deletedEntries" @put-back="putBack" />
            </template>
        </template>
    </div>
</template>
