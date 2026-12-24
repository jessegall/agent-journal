<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import HealthCounts from "@components/health/HealthCounts.vue";
import Icon from "@components/icon/Icon.vue";
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import Logo from "@components/icon/Logo.vue";
import Menu from "@components/menu/Menu.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import { useViewer } from "@/composables/useViewer";
import { useAppContext } from "@/framework/appContext";
import { useHealth } from "@shared/health";
import { MenuBinding, type MenuPageActions } from "@shared/menuActions";
import { useAppearance } from "@shared/useAppearance";
import { useMenuHost } from "@shared/useContextMenu";
import type { MenuItemData, PageMenuActionData, ShellData } from "@/generated/types/all";

/**
 * The name of the journal at the top of the sidebar, which opens the menu of the journal: its settings and users, how it
 * looks, who is signed in, and its version. The narrow sidebar shows only the mark. A guest sees the name alone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
    isMini?: boolean;
}>();

const open = defineModel<boolean>("open", { default: false });

const VISITING: MenuPageActions = {
    choose: (action) => {
        if (action.href !== null) router.visit(action.href, { method: action.method });
    },
};

const JOURNAL = new MenuBinding({ key: "journal", subject: "" });

// ----------[ Composables ]----------

const { isGuest, name, roleLine, initials } = useViewer();
const { installation } = useAppContext();
const health = useHealth();
const host = useMenuHost();

// ----------[ Computed ]----------

const triggerClass = computed(() => {
    const shape = props.isMini ? "size-8 justify-center" : "min-h-7 max-w-full gap-[7px] px-1.5 py-1 text-left";

    return `min-w-0 rounded-button text-text transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel max-[760px]:min-h-11 max-[760px]:gap-[9px] max-[760px]:px-2 ${shape}`;
});

// ----------[ Watchers ]----------

watch(
    () => props.isMini,
    () => {
        open.value = false;
    },
);

// ----------[ Lifecycle ]----------

useAppearance();

// ----------[ Methods ]----------

function choose(item: MenuItemData): void {
    open.value = false;
    host.run(item, document.body, VISITING, JOURNAL);
}

function holdsHealth(item: MenuItemData): boolean {
    if (health.value === null || item.action?.type !== "page") return false;

    const { href } = (item.action as PageMenuActionData).page;

    return href !== null && new URL(health.value.href, window.location.origin).pathname.startsWith(`${href}/`);
}
</script>

<template>
    <template v-if="isGuest">
        <span class="flex min-w-0 items-center gap-[7px] px-1.5 text-body font-semibold">
            <Logo />
            <template v-if="!isMini">
                <span class="truncate">{{ installation.name }}</span>
            </template>
        </span>
    </template>
    <template v-else>
        <Menu
            v-model:open="open"
            :label="installation.name"
            align="left"
            :width="240"
            :keeps-mounted="false"
            :trigger-class="triggerClass"
            raised
            sheet-on-phone
            class="min-w-0"
            data-journal-menu
        >
            <template #trigger>
                <Logo />
                <template v-if="!isMini">
                    <span
                        class="line-clamp-2 min-w-0 text-body leading-4 font-semibold [overflow-wrap:anywhere] max-[760px]:text-[15px] max-[760px]:leading-[18px]"
                        >{{ installation.name }}</span
                    >
                    <Icon name="caret" :size="14" class="flex-none text-text-3" />
                </template>
            </template>
            <template #header>
                <div class="hidden h-13 items-center border-b border-line px-1.5 max-[760px]:flex">
                    <IconButton icon="back" :label="shell.menu.back" class="size-11!" @click="open = false" />
                    <b class="min-w-0 truncate pl-1 text-[15px] font-semibold">{{ installation.name }}</b>
                </div>
            </template>
            <MenuDataGroups :menu="shell.journalMenu" @choose="choose">
                <template #viewer>
                    <div
                        class="flex min-h-8 items-center gap-[9px] px-2 text-field font-medium text-text pointer-coarse:min-h-11 pointer-coarse:text-card"
                        data-menu-viewer
                    >
                        <InitialsAvatar :initials="initials" class="-mx-1 size-5.5 bg-chip text-[10px] font-medium" />
                        <span class="min-w-0 truncate">{{ name }}</span>
                        <template v-if="roleLine">
                            <span class="ml-auto flex-none text-small font-normal text-text-3">{{ roleLine }}</span>
                        </template>
                    </div>
                </template>
                <template #end="{ item }">
                    <template v-if="holdsHealth(item)">
                        <HealthCounts />
                    </template>
                </template>
            </MenuDataGroups>
            <template #footer>
                <p
                    class="border-t border-line pt-[7px] pr-3.5 pb-2 pl-[37px] text-meta leading-[18px] text-text-3"
                    data-installed-version
                >
                    {{ installation.versionLabel }}
                </p>
            </template>
        </Menu>
    </template>
</template>
