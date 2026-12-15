<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { useAppearance, type Appearance } from "@/composables/useAppearance";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useViewer } from "@/composables/useViewer";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import ViewerAvatar from "./ViewerAvatar.vue";
import UserMenuFooter from "@components/shell/UserMenuFooter.vue";

/**
 * The menu of the signed-in user, opening above its button: who they are and the journal's version at its top, the
 * colour scheme, full screen, the keyboard help and sign out. The button's own look comes in by its slot and class.
 */

// ----------[ Setup ]----------

defineProps<{
    shell: ShellData;
    triggerClass: string;
    describedBy?: string;
}>();

const open = defineModel<boolean>("open", { required: true });

const SCHEMES = {
    light: "sun",
    dark: "moon",
    system: "monitor",
} as const;

// ----------[ Composables ]----------

const { name, roleLine } = useViewer();
const { installation } = useAppContext();
const { appearance, update } = useAppearance();
const { isHelpOpen } = useShellOverlays();

// ----------[ Methods ]----------

function changeAppearance(scheme: Appearance): void {
    update(scheme);
    open.value = false;
}

function fullScreen(): void {
    open.value = false;
    if (document.fullscreenElement) {
        void document.exitFullscreen();
        return;
    }
    void document.documentElement.requestFullscreen();
}

function shortcuts(): void {
    open.value = false;
    isHelpOpen.value = true;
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
        <MenuGroup :label="shell.schemeLabel">
            <template v-for="(icon, scheme) in SCHEMES" :key="scheme">
                <MenuItem radio :checked="appearance === scheme" @click="changeAppearance(scheme)">
                    <template #leading><Icon :name="icon" :size="14" /></template>
                    {{ shell.schemes[scheme] }}
                </MenuItem>
            </template>
        </MenuGroup>
        <MenuSeparator />
        <MenuItem @click="fullScreen">
            <template #leading><Icon name="wide" :size="14" /></template>
            {{ shell.fullScreenLabel }}
        </MenuItem>
        <MenuItem @click="shortcuts">
            <template #leading><Icon name="keyboard" :size="14" /></template>
            {{ shell.keyboardHelpLabel }}
            <template #trailing><KeyboardKey variant="bare" decorative>?</KeyboardKey></template>
        </MenuItem>
        <template v-if="shell.signOut.href" #footer>
            <UserMenuFooter :href="shell.signOut.href" :label="shell.signOut.label" />
        </template>
    </Menu>
</template>
