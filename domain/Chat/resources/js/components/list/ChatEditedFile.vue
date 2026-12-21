<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PathText from "@components/text/PathText.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { useShownPaths } from "@shared/shownPath";
import { translate } from "@shared/translate";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import type { ChatEditedFileData } from "@generated/types/chat";
import ChatFileEdit from "./ChatFileEdit.vue";

/**
 * The changed file's path and totals, kept in view while its edits scroll past.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    file: ChatEditedFileData;
    openByDefault: boolean;
    showsWholeFile: boolean;
}>();

// ----------[ State ]----------

const openChoice = ref<boolean>();
const isOpen = computed(() => openChoice.value ?? props.openByDefault);

// ----------[ Composables ]----------

const { shown } = useShownPaths();

const editTarget = useMenuTarget(() => ({
    ...splitMark(props.file.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(expandable, { isExpanded: isOpen.value, toggle })],
}));

// ----------[ Computed ]----------

const latestChange = computed(() => props.file.edits[0].change);
const path = computed(() => shown(latestChange.value.path));

// ----------[ Methods ]----------

function toggle(): void {
    openChoice.value = !isOpen.value;
}
</script>

<template>
    <li class="min-w-0 border-b border-line bg-bg" data-chat-edited-file>
        <div
            class="flex min-w-0 items-center bg-inherit"
            :class="{ 'sticky top-[var(--file-edit-header-offset,0px)] z-2': isOpen }"
            :data-context-menu="file.contextMenu ? editTarget.mark : undefined"
            data-chat-edited-file-header
        >
            <BaseButton
                class="flex min-h-10 min-w-0 flex-1 items-center gap-2.25 py-1 pr-4 pl-4 text-left text-field hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-12"
                :aria-expanded="isOpen"
                @click="toggle"
            >
                <Icon
                    name="chevron"
                    :size="12"
                    class="flex-none text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                    :class="{ 'rotate-90': isOpen }"
                />
                <PathText class="min-w-0 flex-1" :path="path" data-chat-file-edit-path />
                <span v-if="latestChange.copy" class="max-w-1/4 truncate text-badge text-text-3" data-chat-file-edit-copy>
                    {{ translate("chat.frontend.list.file_edit.in_copy", { copy: latestChange.copy }) }}
                </span>
                <span class="flex-none text-small text-tone-good tabular-nums" data-chat-file-edit-added>+{{ file.added }}</span>
                <span class="flex-none text-small text-danger tabular-nums" data-chat-file-edit-removed>−{{ file.removed }}</span>
            </BaseButton>
            <template v-if="file.contextMenu">
                <ItemMenuButton :mark="editTarget.mark" :subject="path" />
            </template>
        </div>
        <template v-if="isOpen">
            <p v-if="showsWholeFile" class="border-t border-line px-4 py-1 text-small text-text-3">
                {{ translate("chat.frontend.list.file_edit.recorded_lines") }}
            </p>
            <ol class="border-t border-line [&>li:last-child]:border-b-0">
                <template v-for="edit in file.edits" :key="edit.key">
                    <ChatFileEdit :edit="edit" :shows-whole-file="showsWholeFile" />
                </template>
            </ol>
        </template>
    </li>
</template>
