<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import DisclosureItem from "@components/list/DisclosureItem.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PathText from "@components/text/PathText.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { timeAgo } from "@shared/format";
import { useNow } from "@shared/useNow";
import { useShownPaths } from "@shared/shownPath";
import { translate } from "@shared/translate";
import { splitMark } from "@shared/menuTarget";
import { useMenuTarget } from "@shared/useContextMenu";
import type { ChatEditedFileData, ChatFileEditDetailsData } from "@generated/types/chat";
import ChatFileEdit from "./ChatFileEdit.vue";

/**
 * The changed file's path, totals and how long ago it changed last, kept in view while its edits scroll past.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    file: ChatEditedFileData;
    details?: ChatFileEditDetailsData;
    failed: boolean;
    showsWholeFile: boolean;
}>();

const emit = defineEmits<{
    retry: [];
}>();

const open = defineModel<boolean>("open", { required: true });

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const now = useNow();

const editTarget = useMenuTarget(() => ({
    ...splitMark(props.file.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(expandable, { isExpanded: open.value, toggle })],
}));

// ----------[ Computed ]----------

const path = computed(() => shown(props.file.displayPath));
const time = computed(() => timeAgo(props.file.editedAt, now.value));
const needsDetails = computed(() => props.details?.editKey !== props.file.editKey);

const rowAttributes = computed(() => ({
    class: open.value ? "sticky top-[var(--file-edit-header-offset,0px)] z-2 bg-inherit" : undefined,
    "data-context-menu": props.file.contextMenu ? editTarget.mark : undefined,
    "data-chat-edited-file-header": "",
}));

// ----------[ Methods ]----------

function toggle(): void {
    open.value = !open.value;
}
</script>

<template>
    <DisclosureItem
        v-model:open="open"
        variant="custom"
        class="min-w-0 border-b border-line bg-bg"
        data-chat-edited-file
        row="beside"
        :row-attributes="rowAttributes"
    >
        <template #row>
            <PathText class="min-w-0 flex-1" :path="path" data-chat-file-edit-path />
            <span class="flex-none text-small text-text-3" data-chat-file-edit-time>{{ time }}</span>
            <template v-if="file.added + file.removed > 0">
                <span class="flex-none text-small text-tone-good tabular-nums" data-chat-file-edit-added>
                    +{{ file.added }}
                </span>
                <span class="flex-none text-small text-danger tabular-nums" data-chat-file-edit-removed>
                    −{{ file.removed }}
                </span>
            </template>
            <template v-else>
                <span class="flex-none text-small text-text-3" data-chat-file-edit-unknown>
                    {{ translate("chat.frontend.list.file_edit.no_lines") }}
                </span>
            </template>
        </template>
        <template #after-row>
            <template v-if="file.contextMenu">
                <ItemMenuButton :mark="editTarget.mark" :subject="path" />
            </template>
        </template>
        <template #detail>
            <template v-if="needsDetails">
                <div class="flex items-center gap-2 border-t border-line px-4 py-2 text-small text-text-3">
                    <template v-if="failed">
                        <span role="status">{{ translate("chat.frontend.list.file_edit.load_failed") }}</span>
                        <BaseButton class="text-field underline" @click="emit('retry')">
                            {{ translate("core.frontend.words.retry") }}
                        </BaseButton>
                    </template>
                    <template v-else>
                        <span class="flex items-center gap-2" role="status">
                            <Spinner />
                            {{ translate("chat.frontend.list.file_edit.loading") }}
                        </span>
                    </template>
                </div>
            </template>
            <template v-if="details && showsWholeFile">
                <p class="border-t border-line px-4 py-1 text-small text-text-3">
                    {{ translate("chat.frontend.list.file_edit.recorded_lines") }}
                </p>
            </template>
            <template v-if="details">
                <ol class="border-t border-line [&>li:last-child]:border-b-0">
                    <template v-for="edit in details.edits" :key="edit.key">
                        <ChatFileEdit :edit="edit" :path="file.path" :shows-whole-file="showsWholeFile" />
                    </template>
                </ol>
            </template>
        </template>
    </DisclosureItem>
</template>
