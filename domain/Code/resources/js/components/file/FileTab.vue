<script setup lang="ts">
import Tab from "@components/tabs/Tab.vue";
import { provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import { withMarkedTurns } from "@shared/turningSigns";
import type { MenuData } from "@/generated/types/core";
import type { CodeTabChoice } from "@generated/types/code";
import { fileTab } from "../../menuActions";

/**
 * The tab of one open file, with the menu of that file: what would do nothing for this tab is left out of it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
    label: string;
    paths: string[];
    menu: MenuData;
}>();

const emit = defineEmits<{
    choose: [choice: CodeTabChoice];
}>();

// ----------[ Composables ]----------

const target = useMenuTarget(() => ({
    key: props.menu.key,
    subject: props.path,
    menu: menuOfTab(),
    capabilities: [provideMenuCapability(fileTab, { choose: (choice) => emit("choose", choice) })],
}));

// ----------[ Methods ]----------

function menuOfTab(): MenuData {
    const place = props.paths.indexOf(props.path);
    const idle = new Set<string>([
        ...(props.paths.length < 2 ? ["closeOthers"] : []),
        ...(place === 0 ? ["closeLeft"] : []),
        ...(place === props.paths.length - 1 ? ["closeRight"] : []),
    ]);

    return {
        ...props.menu,
        groups: props.menu.groups.map((group) => ({
            ...group,
            items: group.items.filter((item) => !idle.has(item.key)),
        })),
    };
}
</script>

<template>
    <Tab
        bare
        pill
        closable
        :value="path"
        :label="label"
        :title="withMarkedTurns(path)"
        :data-context-menu="target.mark"
    />
</template>
