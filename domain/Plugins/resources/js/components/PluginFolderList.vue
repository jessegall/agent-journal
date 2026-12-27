<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { FolderList, PluginFolderData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { useFolderLines } from "../composables/folderLines";
import PluginFolderEntry from "./PluginFolderEntry.vue";
import PluginFolderGroup from "./PluginFolderGroup.vue";
import PluginFolderLine from "./PluginFolderLine.vue";

/**
 * One list of folders, changed in place: Add turns into a field in the same line, and a removed folder keeps its place
 * with Undo. A long list shows its first ones, and what was just added.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    side: FolderList;
    title: string;
    blank: string;
    folders: readonly PluginFolderData[];
    disabled: boolean;
}>();

const isOpen = defineModel<boolean>("open", { required: true });

const MOST_ON_PAGE = 12;
const MOST_ON_PHONE = 6;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);
const { lines, add, remove, undo } = useFolderLines(props.side, () => props.folders);

// ----------[ Computed ]----------

const most = computed(() => (isPhone.value ? MOST_ON_PHONE : MOST_ON_PAGE));

const shown = computed(() => {
    const isShort = lines.value.length <= most.value + 1;

    return isWhole.value || isShort
        ? lines.value
        : lines.value.filter((line, place) => place < most.value || line.isFresh);
});

const more = computed(() => lines.value.length - shown.value.length);
const isBlank = computed(() => lines.value.every(({ isRemoved }) => isRemoved));
const addLabel = computed(() => translate("plugins.frontend.plugin_folder_list.add_to", { list: props.title }));
</script>

<template>
    <PluginFolderGroup :title="title">
        <template v-if="!disabled" #aside>
            <template v-if="isOpen">
                <PluginFolderEntry
                    :side="side"
                    :list-name="title"
                    :label="addLabel"
                    @add="add"
                    @close="isOpen = false"
                />
            </template>
            <template v-else>
                <GhostButton
                    size="small"
                    class="-mr-2.5 ml-auto h-7! max-[760px]:h-11! max-[760px]:text-field!"
                    :aria-label="addLabel"
                    data-plugin-folder-add
                    @click="isOpen = true"
                >
                    <Icon name="plus" :size="13" />
                    {{ translate("plugins.frontend.plugin_folder_list.add") }}
                </GhostButton>
            </template>
        </template>
        <template v-for="line in shown" :key="line.folder.pattern">
            <PluginFolderLine
                :line="line"
                :disabled="disabled"
                @remove="remove(line.folder)"
                @undo="undo(line.folder)"
            />
        </template>
        <template v-if="isBlank">
            <li
                class="flex min-h-11.5 items-center border-t border-line text-small text-text-3"
                data-plugin-folder-blank
            >
                {{ blank }}
            </li>
        </template>
        <template #under>
            <template v-if="more > 0">
                <BaseButton
                    class="flex min-h-11.5 w-full items-center border-t border-line text-left text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    data-plugin-folder-more
                    @click="isWhole = true"
                >
                    {{ translate("plugins.frontend.plugin_folder_list.more", { count: more }) }}
                </BaseButton>
            </template>
        </template>
    </PluginFolderGroup>
</template>
