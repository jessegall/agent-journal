<script setup lang="ts">
import { computed } from "vue";
import Icon from "@library/Icon";
import OptionCards from "@library/OptionCards";
import type { RepositoryAccountData } from "@library/CoreTypes";
import { projectWays, type LinkWay } from "./projectWays";

/**
 * The ways to link a project, each a way into its own screen: choosing one opens it at once. GitHub names its
 * connected login.
 */
const props = defineProps<{ isLocalInstallation: boolean; githubAccount: RepositoryAccountData }>();
const emit = defineEmits<{ open: [way: LinkWay] }>();

/** Choose a folder is offered only where the journal runs on this computer: a server cannot reach its folders. */
const options = computed(() => {
    const ways = [
        { ...projectWays.repository, value: "repository" as const, aside: props.githubAccount.login ?? "" },
        { ...projectWays.folder, value: "folder" as const, aside: "This computer" },
        { ...projectWays.cli, value: "cli" as const, aside: "Any machine" },
    ];

    return ways.filter((way) => way.value !== "folder" || props.isLocalInstallation);
});

function open(way: LinkWay | null): void {
    if (way !== null) emit("open", way);
}
</script>

<template>
    <OptionCards :model-value="null" label="How to link a project" :options="options" data-link-project-ways
        @update:model-value="open" @confirm="open">
        <template #icon="{ value }"><Icon :name="projectWays[value].icon" :size="16" /></template>
    </OptionCards>
</template>
