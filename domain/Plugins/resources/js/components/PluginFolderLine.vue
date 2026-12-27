<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { numberText } from "../composables/findingNumbers";
import type { FolderLine } from "../composables/folderLines";
import { folderName } from "../composables/folderNames";
import PluginFolderName from "./PluginFolderName.vue";

/**
 * One folder of a list with how many files it is about, or that it is gone, and its remove. A removed one is struck out
 * and gives Undo.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: FolderLine;
    disabled: boolean;
}>();

const emit = defineEmits<{
    remove: [];
    undo: [];
}>();

// ----------[ Computed ]----------

const folder = computed(() => props.line.folder);
const name = computed(() => folderName(folder.value.pattern));
const count = computed(() => (folder.value.count ? numberText(folder.value.count) : null));
</script>

<template>
    <li
        class="flex min-h-11.5 min-w-0 items-center gap-2 border-t border-line py-1.5 text-small max-[760px]:py-px"
        :data-plugin-folder="folder.pattern"
    >
        <PluginFolderName
            class="min-w-0 flex-1"
            :class="{ 'line-through': line.isRemoved }"
            :pattern="folder.pattern"
            :is-quiet="line.isRemoved"
        />
        <template v-if="line.isRemoved">
            <template v-if="!disabled">
                <GhostButton
                    size="small"
                    class="-mr-2.5 h-7! text-text! max-[760px]:-mr-3.25 max-[760px]:h-11! max-[760px]:px-3!"
                    :aria-label="translate('plugins.frontend.plugin_folder_line.undo_folder', { folder: name })"
                    data-plugin-folder-undo
                    @click="emit('undo')"
                >
                    {{ translate("plugins.frontend.plugin_folder_line.undo") }}
                </GhostButton>
            </template>
        </template>
        <template v-else>
            <template v-if="line.isFresh">
                <Icon name="tick" :size="13" bold class="flex-none text-tone-good" data-plugin-folder-fresh />
            </template>
            <template v-if="folder.isGone">
                <span class="flex-none text-tone-warn" data-plugin-folder-gone>
                    {{ translate("plugins.frontend.plugin_folder_line.not_found") }}
                </span>
            </template>
            <template v-else-if="count">
                <span class="flex-none text-text-3 tabular-nums" data-plugin-folder-count>{{ count }}</span>
            </template>
            <template v-if="!disabled">
                <IconButton
                    icon="close"
                    size="lg"
                    :icon-size="14"
                    class="-mr-1.75 text-text-4! hover:text-text! max-[760px]:-mr-3.75 max-[760px]:size-11!"
                    :label="translate('plugins.frontend.plugin_folder_line.remove', { folder: name })"
                    data-plugin-folder-remove
                    @click="emit('remove')"
                />
            </template>
        </template>
    </li>
</template>
