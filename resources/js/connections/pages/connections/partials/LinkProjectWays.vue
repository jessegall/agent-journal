<script setup lang="ts">
import { computed } from "vue";
import Icon from "@library/Icon";
import OptionCards from "@library/OptionCards";
import type { RepositoryAccountData } from "@library/CoreTypes";
import { projectWays, type LinkWay } from "./projectWays";

/**
 * The ways to link a project, each a way into its own screen: choosing one opens it at once. GitHub names its
 * connected login; a folder chosen on a journal that runs on a server is marked, since the browser cannot reach it.
 */
const props = defineProps<{ isLocalInstallation: boolean; githubAccount: RepositoryAccountData }>();
const emit = defineEmits<{ open: [way: LinkWay] }>();

const options = computed(() => [
    { ...projectWays.repository, value: "repository", aside: props.githubAccount.login ?? "", warning: false },
    { ...projectWays.folder, value: "folder", aside: props.isLocalInstallation ? "This computer" : "On a server",
        warning: !props.isLocalInstallation },
    { ...projectWays.cli, value: "cli", aside: "Any machine", warning: false },
] as const);

function open(way: LinkWay | null): void {
    if (way !== null) emit("open", way);
}
</script>

<template>
    <OptionCards :model-value="null" label="How to link a project" :options="options" data-link-project-ways
        @update:model-value="open" @confirm="open">
        <template #icon="{ value }"><Icon :name="projectWays[value].icon" :size="16" /></template>
        <template #aside="{ warning, aside }">
            <span class="inline-flex items-center gap-1" :class="{ 'text-tone-warn': warning }">
                <template v-if="warning"><Icon name="warn" :size="14" data-option-warning /></template>
                {{ aside }}
            </span>
        </template>
    </OptionCards>
</template>
