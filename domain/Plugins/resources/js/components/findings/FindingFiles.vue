<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { FindingFileData, OpenedFindingFileData } from "@generated/types/plugins";
import { hasCommandKey } from "@shared/hasCommandKey";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { numberText } from "../../composables/findingNumbers";
import type { FindingSelection } from "../../composables/findingSelection";
import FindingFileItem from "./FindingFileItem.vue";
import FindingFileMenu from "./FindingFileMenu.vue";

/**
 * The files with findings under their folders, the fullest first. A file can be opened to its lines, picked, and given to
 * an agent from its menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: readonly FindingFileData[];
    fileCount: number;
    opened: OpenedFindingFileData | null;
    openedPath: string | null;
    selection: FindingSelection;
    canGive: boolean;
    hrefOf: (id: string) => string;
    moreHref: string;
}>();

const emit = defineEmits<{
    open: [path: string | null];
    give: [file: FindingFileData];
}>();

// ----------[ State ]----------

const shut = ref<string[]>([]);
const menu = useTemplateRef<InstanceType<typeof FindingFileMenu>>("menu");

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const folders = computed(() => {
    const byFolder = Map.groupBy(props.files, (file) => file.folder);

    return [...byFolder].map(([folder, files]) => ({
        folder,
        files,
        count: files.reduce((sum, file) => sum + file.count, 0),
    }));
});

const more = computed(() => props.fileCount - props.files.length);

// ----------[ Methods ]----------

function flip(folder: string): void {
    shut.value = shut.value.includes(folder) ? shut.value.filter((name) => name !== folder) : [...shut.value, folder];
}

function pick(file: FindingFileData): void {
    props.selection.toggle({ path: file.path, id: null, rules: file.rules });
}

function linesOf(file: FindingFileData): OpenedFindingFileData["lines"] | null {
    return props.opened?.path === file.path ? props.opened.lines : null;
}

function press(event: KeyboardEvent): void {
    const path = (event.target as Element).closest<HTMLElement>("[data-finding-file]")?.dataset.path;
    const file = props.files.find((listed) => listed.path === path);
    if (file === undefined || hasCommandKey(event) || event.altKey) return;

    const actions: Record<string, () => void> = {
        c: () => void copy(file.path),
        x: () => pick(file),
        g: () => props.canGive && emit("give", file),
    };

    actions[event.key.toLowerCase()]?.();
}
</script>

<template>
    <div class="flex-1 border-t border-line pt-2 pb-20" data-finding-files @keydown="press">
        <template v-for="group in folders" :key="group.folder">
            <section :aria-label="group.folder">
                <BaseButton
                    class="flex h-8.5 w-full items-center gap-2 px-4 text-small text-text-3 outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:px-6"
                    :aria-expanded="!shut.includes(group.folder)"
                    data-finding-folder
                    @click="flip(group.folder)"
                >
                    <Icon :name="shut.includes(group.folder) ? 'chevron' : 'chevron-down'" :size="12" />
                    <Icon name="folder" :size="14" />
                    <span class="truncate font-mono font-medium text-text-2">{{ group.folder }}</span>
                    <span class="tabular-nums">{{ numberText(group.count) }}</span>
                </BaseButton>
                <template v-if="!shut.includes(group.folder)">
                    <ul class="m-0 list-none p-0">
                        <template v-for="file in group.files" :key="file.path">
                            <FindingFileItem
                                :file="file"
                                :is-picked="selection.isPicked(file.path)"
                                :is-open="openedPath === file.path"
                                :lines="linesOf(file)"
                                :href-of="hrefOf"
                                @pick="pick(file)"
                                @open="emit('open', openedPath === file.path ? null : file.path)"
                                @menu="menu?.openAt(file, $event)"
                            />
                        </template>
                    </ul>
                </template>
            </section>
        </template>
        <template v-if="more > 0">
            <Link
                :href="moreHref"
                preserve-scroll
                preserve-state
                class="mx-1.5 flex min-h-11 items-center rounded-button px-2.5 text-body text-text-2 hover:bg-hover sm:mx-3 sm:min-h-9 sm:px-3"
                data-finding-files-more
            >
                {{ translate("plugins.frontend.findings.more", { count: numberText(more) }) }}
            </Link>
        </template>
        <FindingFileMenu
            ref="menu"
            :can-give="canGive"
            :href-of="hrefOf"
            @copy="copy($event.path)"
            @give="emit('give', $event)"
            @pick="pick"
        />
    </div>
</template>
