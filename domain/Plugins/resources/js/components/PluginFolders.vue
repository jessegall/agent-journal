<script setup lang="ts">
import { computed, ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { FolderList, PluginFoldersData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../composables/findingNumbers";
import PluginFolderList from "./PluginFolderList.vue";
import PluginFolderSkeleton from "./PluginFolderSkeleton.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The folders of the project the plugin checks and those it leaves out, with how many files are left to check and the
 * button that has the plugin look for them. Only one of the two lists is added to at a time.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    folders: PluginFoldersData;
    disabled: boolean;
}>();

const CHECKED = translate("plugins.frontend.plugin_folders.checked");
const LEFT_OUT = translate("plugins.frontend.plugin_folders.left_out");

// ----------[ State ]----------

const openSide = ref<FolderList | null>(null);

// ----------[ Computed ]----------

const filesLabel = computed(() => {
    const count = props.folders.filesCount;

    return count === null
        ? null
        : translate("plugins.frontend.plugin_folders.files", { count, files: numberText(count) });
});

// ----------[ Methods ]----------

function openAt(side: FolderList, isOpen: boolean): void {
    openSide.value = isOpen ? side : null;
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_folders.title')">
        <template v-if="!folders.isLooking" #aside>
            <span class="flex items-center gap-3">
                <template v-if="folders.failure">
                    <span class="text-small text-tone-warn" role="status" data-plugin-folder-failure>
                        {{ folders.failure }}
                    </span>
                </template>
                <template v-else-if="filesLabel !== null">
                    <span class="text-small whitespace-nowrap text-text-3 tabular-nums" data-plugin-folder-files>
                        {{ filesLabel }}
                    </span>
                </template>
                <template v-if="folders.search"><PageActionButton :action="folders.search" /></template>
            </span>
        </template>
        <div>
            <template v-if="folders.isLooking">
                <PluginFolderSkeleton :title="CHECKED" :count="3" />
                <PluginFolderSkeleton :title="LEFT_OUT" :count="6" />
            </template>
            <template v-else>
                <PluginFolderList
                    side="checked"
                    :title="CHECKED"
                    :blank="translate('plugins.frontend.plugin_folders.automatic')"
                    :folders="folders.checked"
                    :disabled="disabled"
                    :open="openSide === 'checked'"
                    @update:open="openAt('checked', $event)"
                />
                <PluginFolderList
                    side="left_out"
                    :title="LEFT_OUT"
                    :blank="translate('plugins.frontend.plugin_folders.none')"
                    :folders="folders.leftOut"
                    :disabled="disabled"
                    :open="openSide === 'left_out'"
                    @update:open="openAt('left_out', $event)"
                />
            </template>
        </div>
    </PluginSection>
</template>
