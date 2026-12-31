<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import { useFittingTabs } from "@shared/useFittingTabs";
import type { MenuData } from "@/generated/types/core";
import type { CodeTabChoice } from "@generated/types/code";
import FileTab from "./FileTab.vue";
import { fileIconOf, nameOf, tabLabels } from "../../fileTree";

/**
 * The open files, each a tab that closes and can be dragged to another place. Those that do not fit stand in a menu
 * behind their number.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    paths: string[];
    current: string | null;
    tabMenu: MenuData;
}>();

const emit = defineEmits<{
    open: [path: string];
    close: [path: string];
    closeOthers: [path: string];
    closeAll: [];
    move: [path: string, before: string | null];
    choose: [path: string, choice: CodeTabChoice];
}>();

const MENU_WIDTH = 36;

// ----------[ State ]----------

const band = useTemplateRef<HTMLElement>("band");

// ----------[ Composables ]----------

const hiddenPaths = useFittingTabs(
    band,
    () => props.paths.map((path, index) => ({ key: path, isKept: path === props.current, rank: -index })),
    () => MENU_WIDTH,
);

// ----------[ Computed ]----------

const labels = computed(() => tabLabels(props.paths));
const shown = computed(() => props.paths.filter((path) => !hiddenPaths.value.includes(path)));
const hidden = computed(() => props.paths.filter((path) => hiddenPaths.value.includes(path)));

// ----------[ Methods ]----------

function closeCurrent(): void {
    if (props.current !== null) emit("close", props.current);
}

function closeAllButCurrent(): void {
    if (props.current !== null) emit("closeOthers", props.current);
}
</script>

<template>
    <div
        ref="band"
        class="flex h-9 flex-none items-center gap-1 overflow-hidden border-b border-line px-1.5"
        data-file-tabs
    >
        <Tabs
            variant="bare"
            class="min-w-0"
            :label="translate('code.frontend.tabs.label')"
            :model-value="current ?? ''"
            :has-panels="false"
            reorderable
            @update:model-value="emit('open', $event)"
            @close="emit('close', $event)"
            @move="(path, before) => emit('move', path, before)"
        >
            <template #tabs>
                <template v-for="path in shown" :key="path">
                    <FileTab
                        :path="path"
                        :label="labels.get(path) ?? path"
                        :paths="paths"
                        :menu="tabMenu"
                        @choose="emit('choose', path, $event)"
                    />
                </template>
            </template>
        </Tabs>
        <template v-if="hidden.length > 0">
            <Menu look="small" :label="translate('code.frontend.tabs.hidden', { count: hidden.length })">
                <template #trigger>+{{ hidden.length }}</template>
                <template v-for="path in hidden" :key="path">
                    <MenuItem @click="emit('open', path)">
                        <template #leading><Icon :name="fileIconOf(nameOf(path))" :size="14" /></template>
                        {{ labels.get(path) }}
                    </MenuItem>
                </template>
            </Menu>
        </template>
        <span class="flex-1" />
        <Menu :label="translate('code.frontend.tabs.actions')">
            <MenuItem :disabled="current === null" @click="closeCurrent">
                {{ translate("code.frontend.tabs.close") }}
            </MenuItem>
            <MenuItem :disabled="current === null || paths.length < 2" @click="closeAllButCurrent">
                {{ translate("code.frontend.tabs.close_others") }}
            </MenuItem>
            <MenuItem @click="emit('closeAll')">{{ translate("code.frontend.tabs.close_all") }}</MenuItem>
        </Menu>
    </div>
</template>
