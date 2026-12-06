<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { Appearance } from "@/composables/useAppearance";
import { useAppearance } from "@/composables/useAppearance";
import { useFocusMode } from "@/composables/useFocusMode";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSidebar } from "@/composables/useSidebar";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import { projectLabel, useProject } from "@/composables/useProject";
import NotificationBell from "./NotificationBell.vue";
import ProjectMenu from "./ProjectMenu.vue";
import TopbarSearch from "./TopbarSearch.vue";

/**
 * The 40 px topbar: the journal and page breadcrumb; on the right the project menu, the search box, the notification
 * bell with its unread count, the button that folds the sidebar to its rail (on a phone, opens the navigation sheet),
 * the theme menu, full screen, and the signed-in user with sign out, which hands off to the authentication sign-out.
 */
defineProps<{ title: string; shell: ShellData }>();

const { installation, viewer } = useAppContext();
const appName = computed(() => installation.value.name);
const userName = computed(() => viewer.value.name);
const { selected, projects } = useProject();
const projectName = computed(() => selected.value === null ? null : projectLabel(selected.value, projects.value));
const { appearance, update } = useAppearance();
const { toggle: toggleSidebar, isMini } = useSidebar();
const { isPaletteOpen, isHelpOpen } = useShellOverlays();
const { isOn: isFocusOn, isAvailable: canFocus, toggle: toggleFocus } = useFocusMode();

const schemes: Appearance[] = ["system", "light", "dark"];

function toggleFullScreen(): void {
    if (document.fullscreenElement) {
        void document.exitFullscreen();

        return;
    }

    void document.documentElement.requestFullscreen();
}
</script>

<template>
    <header class="relative flex h-10 shrink-0 items-center gap-2 border-b border-border px-4 text-body text-text-2">
        <!-- On a phone the page names itself under the bar, so the bar keeps its room for the actions. -->
        <nav class="flex min-w-0 items-center gap-2 max-sm:hidden" :aria-label="shell.breadcrumbLabel">
            <span class="size-2 rounded-[2px] bg-brand" aria-hidden="true"></span>
            <span>{{ appName }}</span>
            <template v-if="projectName">
                <span class="text-text-4" aria-hidden="true">/</span>
                <span class="truncate">{{ projectName }}</span>
            </template>
            <span class="text-text-4" aria-hidden="true">/</span>
            <span class="truncate font-medium text-text" aria-current="page">{{ title }}</span>
        </nav>
        <span class="flex-1"></span>
        <div class="flex min-w-0 items-center gap-2" role="group" :aria-label="shell.actionsLabel">
            <ProjectMenu :shell="shell" />
            <TopbarSearch :shell="shell" />
            <Button variant="icon" :aria-label="shell.commandsLabel" @click="isPaletteOpen = true"
                ><Icon name="list" :size="13"
            /></Button>
            <Button variant="icon" :aria-label="shell.keyboardHelpLabel" @click="isHelpOpen = true"
                ><Icon name="question" :size="13"
            /></Button>
            <template v-if="userName">
                <NotificationBell />
            </template>
            <Button
                variant="icon"
                :aria-label="isMini ? shell.showPageNames : shell.hidePageNames"
                :title="isMini ? shell.showPageNames : shell.hidePageNames"
                @click="toggleSidebar"
                ><Icon name="list" :size="13"
            /></Button>
            <Menu :label="shell.schemeLabel">
                <template #trigger><Icon name="scheme" :size="13" /></template>
                <template v-for="scheme in schemes" :key="scheme">
                    <MenuItem radio :checked="appearance === scheme" @click="update(scheme)">{{
                        shell.schemes[scheme]
                    }}</MenuItem>
                </template>
            </Menu>
            <Button variant="icon" :aria-label="shell.fullScreenLabel" @click="toggleFullScreen"
                ><Icon name="wide" :size="13"
            /></Button>
            <IconButton
                v-if="canFocus"
                dense
                :icon="isFocusOn ? 'slide-down' : 'slide-up'"
                :label="isFocusOn ? shell.leaveFocusModeLabel : shell.focusModeLabel"
                :pressed="isFocusOn"
                data-focus-mode-toggle
                @click="toggleFocus"
            />
            <template v-if="userName">
                <span class="text-small text-text-3 max-[760px]:hidden">{{ userName }}</span>
                <Form :action="shell.signOut.href ?? undefined" method="post">
                    <Button type="submit" variant="icon" :aria-label="shell.signOut.label"><Icon name="power" :size="13" /></Button>
                </Form>
            </template>
        </div>
    </header>
</template>
