<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import LevelMark from "@components/display/LevelMark.vue";
import Menu from "@components/menu/Menu.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import SettingChoices from "@components/reader/SettingChoices.vue";
import type { PanelItemSettingData, ShellData } from "@/generated/types/core";
import { isAsked } from "@shared/askedActions";
import { translate } from "@shared/translate";
import { useFetchedMenu } from "@shared/useFetchedMenu";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * One setting of a record on its line in a list: the mark of its value as a button, whose menu reads the other values
 * when it opens. A value just chosen shows at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: PanelItemSettingData;
    size: PanelListSize;
    subject: string;
}>();

const BUTTON =
    "relative justify-center rounded-control hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:after:absolute pointer-coarse:after:-inset-y-2 pointer-coarse:after:inset-x-0";

const SIZES = { compact: "h-5.5 w-6", normal: "size-7", large: "size-8" };

// ----------[ Composables ]----------

const page = usePage<{ shell?: ShellData }>();
const { menu, status, read } = useFetchedMenu(() => props.setting.menu.mark);

// ----------[ Computed ]----------

const texts = computed(() => page.props.shell?.menu);
const values = computed(() => menu.value?.setting);
const current = computed(() => values.value?.choices.find(({ action }) => isAsked(action)) ?? props.setting);

const label = computed(() =>
    translate("core.frontend.list.panel_item_setting.label_of", {
        setting: props.setting.title,
        subject: props.subject,
        value: current.value.label,
    }),
);

// ----------[ Methods ]----------

function readValues(): void {
    if (status.value !== "ready") read();
}
</script>

<template>
    <Menu
        :label="label"
        :keeps-mounted="false"
        keeps-open-without-items
        :trigger-class="`${BUTTON} ${SIZES[size]}`"
        sheet-on-phone
        :data-setting-menu="setting.title.toLowerCase()"
        @opened="readValues"
    >
        <template #trigger>
            <LevelMark :mark="setting.mark" :level="current.level" :is-large="size === 'large'" />
        </template>
        <template #header>
            <p class="m-0 px-3.5 pt-2 text-small text-text-3">{{ setting.title }}</p>
        </template>
        <template v-if="values"><SettingChoices :setting="values" :current="current.label" /></template>
        <template v-else-if="status === 'loading'"><MenuLoadingItems :label="texts?.loading ?? ''" /></template>
        <template v-else>
            <MenuNotice :text="texts?.failed ?? ''" :retry-label="page.props.shell?.retry" @retry="read" />
        </template>
    </Menu>
</template>
