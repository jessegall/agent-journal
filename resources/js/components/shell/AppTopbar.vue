<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { useFocusMode } from "@shared/focusMode";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSidebar } from "@/composables/useSidebar";
import { shellSections } from "@layouts/shellSections";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import { projectLabel, useProject } from "@/composables/useProject";
import ConnectionIndicator from "./ConnectionIndicator.vue";
import ProjectMenu from "./ProjectMenu.vue";

// ----------[ Setup ]----------

defineProps<{
    title: string;
    shell: ShellData;
}>();

// ----------[ Composables ]----------

const { installation } = useAppContext();
const { selected, projects } = useProject();
const { toggle: toggleSidebar } = useSidebar();
const { isSearchOpen } = useShellOverlays();
const { isOn: isFocusOn, isAvailable: canFocus, toggle: toggleFocus } = useFocusMode();

// ----------[ Computed ]----------

const appName = computed(() => installation.value.name);
const projectName = computed(() => (selected.value === null ? null : projectLabel(selected.value, projects.value)));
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
            <ConnectionIndicator :shell="shell" />
            <ProjectMenu :shell="shell" />
            <IconButton dense icon="search" :label="shell.searchLabel" haspopup="dialog" @click="isSearchOpen = true" />
            <template v-for="(section, index) in shellSections" :key="index"><component :is="section" /></template>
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
