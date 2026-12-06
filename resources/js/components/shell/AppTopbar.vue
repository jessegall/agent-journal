<script setup lang="ts">
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useFocusMode } from "@/composables/useFocusMode";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSidebar } from "@/composables/useSidebar";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import { projectLabel, useProject } from "@/composables/useProject";
import NotificationBell from "./NotificationBell.vue";
import ProjectMenu from "./ProjectMenu.vue";
import TopbarSearch from "./TopbarSearch.vue";

defineProps<{ title: string; shell: ShellData }>();

const { installation, viewer } = useAppContext();
const appName = computed(() => installation.value.name);
const { selected, projects } = useProject();
const projectName = computed(() => selected.value === null ? null : projectLabel(selected.value, projects.value));
const { toggle: toggleSidebar } = useSidebar();
const { isPaletteOpen } = useShellOverlays();
const { isOn: isFocusOn, isAvailable: canFocus, toggle: toggleFocus } = useFocusMode();
</script>

<template>
    <header class="relative flex h-10 shrink-0 items-center gap-2 border-b border-border px-4 text-body text-text-2">
        <div class="hidden max-[760px]:block">
            <IconButton icon="sidebar-expand" :label="shell.pagesLabel" @click="toggleSidebar" />
        </div>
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
                ><Icon name="command" :size="13"
            /></Button>
            <NotificationBell v-if="viewer.type !== 'guest'" />
            <IconButton
                v-if="canFocus"
                dense
                :icon="isFocusOn ? 'slide-down' : 'slide-up'"
                :label="isFocusOn ? shell.leaveFocusModeLabel : shell.focusModeLabel"
                :pressed="isFocusOn"
                data-focus-mode-toggle
                @click="toggleFocus"
            />
        </div>
    </header>
</template>
