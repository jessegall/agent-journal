<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import NameBlock from "@components/text/NameBlock.vue";
import Menu from "@components/menu/Menu.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import { useAppearance } from "@shared/useAppearance";
import { useViewer } from "@/composables/useViewer";
import { useAppContext } from "@/framework/appContext";
import type { MenuItemData, ShellData } from "@/generated/types/all";
import { MenuBinding, type MenuPageActions } from "@shared/menuActions";
import { useMenuHost } from "@shared/useContextMenu";
import ViewerAvatar from "./ViewerAvatar.vue";

/**
 * The menu of the signed-in user, opening above its button: who they are and the journal's version at its top, then the
 * menu the server sends. What its button shows comes in by its slot.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
    isMini?: boolean;
    describedBy?: string;
}>();

const open = defineModel<boolean>("open", { required: true });

const VISITING: MenuPageActions = {
    choose: (action) => {
        if (action.href !== null) router.visit(action.href, { method: action.method });
    },
};

// ----------[ State ]----------

const ACCOUNT = new MenuBinding({ key: "account", subject: "" });

// ----------[ Composables ]----------

const { name, roleLine } = useViewer();
const { installation } = useAppContext();
const host = useMenuHost();

// ----------[ Computed ]----------

const triggerClass = computed(() => {
    const shape = props.isMini ? "size-8 justify-center" : "h-11 w-full gap-[9px] px-2 text-left leading-tight";

    return `rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel ${shape}`;
});

// ----------[ Lifecycle ]----------

useAppearance();

// ----------[ Methods ]----------

function choose(item: MenuItemData): void {
    open.value = false;
    host.run(item, document.body, VISITING, ACCOUNT);
}
</script>

<template>
    <Menu
        v-model:open="open"
        :label="shell.accountLabel"
        side="above"
        align="left"
        :width="248"
        :keeps-mounted="false"
        :trigger-class="triggerClass"
        :described-by="describedBy"
    >
        <template #trigger><slot name="trigger" /></template>
        <template #header>
            <div class="flex items-center gap-2.5 border-b border-line px-3 py-2.5">
                <ViewerAvatar large />
                <NameBlock>
                    <template #title>
                        <b class="text-field font-medium">{{ name }}</b>
                    </template>
                    <template v-if="roleLine" #subline>{{ roleLine }}</template>
                </NameBlock>
                <span class="self-start font-mono text-[10.5px] text-text-4" data-installed-version>
                    {{ installation.versionLabel }}
                </span>
            </div>
        </template>
        <MenuDataGroups :menu="shell.accountMenu" @choose="choose" />
    </Menu>
</template>
