<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import type { FindingFileData } from "@generated/types/plugins";
import { hasCommandKey } from "@shared/hasCommandKey";
import { translate } from "@shared/translate";

/**
 * What can be done with one file of the list, at the point it was opened at. Each action also has the key it shows.
 */

// ----------[ Setup ]----------

defineProps<{
    canGive: boolean;
    hrefOf: (id: string) => string;
}>();

const emit = defineEmits<{
    copy: [file: FindingFileData];
    give: [file: FindingFileData];
    pick: [file: FindingFileData];
}>();

// ----------[ State ]----------

const menu = useTemplateRef<InstanceType<typeof Menu>>("menu");
const file = ref<FindingFileData | null>(null);

// ----------[ Methods ]----------

function openAt(pointed: FindingFileData, event: MouseEvent): void {
    file.value = pointed;
    menu.value?.openAtPoint(event.clientX, event.clientY, event.currentTarget as HTMLElement);
}

function chooseByKey(event: KeyboardEvent): void {
    if (hasCommandKey(event) || event.altKey || !(event.currentTarget instanceof HTMLElement)) return;

    const items = [...event.currentTarget.querySelectorAll<HTMLElement>("[aria-keyshortcuts]")];
    const chosen = items.find((item) => item.getAttribute("aria-keyshortcuts") === event.key.toUpperCase());
    if (!chosen) return;

    event.preventDefault();
    event.stopPropagation();
    chosen.click();
}

// ----------[ Exports ]----------

defineExpose({
    openAt,
});
</script>

<template>
    <Menu
        ref="menu"
        external
        align="left"
        :label="translate('plugins.frontend.findings.actions')"
        data-finding-file-menu
    >
        <template v-if="file">
            <div class="contents" @keydown="chooseByKey">
                <MenuItem :href="hrefOf(file.firstId)">
                    <template #leading><Icon name="file" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.open_file") }}
                </MenuItem>
                <MenuItem aria-keyshortcuts="C" @click="emit('copy', file)">
                    <template #leading><Icon name="copy" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.copy_path") }}
                    <template #trailing><KeyboardKey decorative>C</KeyboardKey></template>
                </MenuItem>
                <MenuSeparator />
                <template v-if="canGive">
                    <MenuItem aria-keyshortcuts="G" @click="emit('give', file)">
                        <template #leading><Icon name="agents" :size="14" /></template>
                        {{ translate("plugins.frontend.findings.give") }}
                        <template #trailing><KeyboardKey decorative>G</KeyboardKey></template>
                    </MenuItem>
                </template>
                <MenuItem aria-keyshortcuts="X" @click="emit('pick', file)">
                    <template #leading><Icon name="tick" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.select") }}
                    <template #trailing><KeyboardKey decorative>X</KeyboardKey></template>
                </MenuItem>
            </div>
        </template>
    </Menu>
</template>
