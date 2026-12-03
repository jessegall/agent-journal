<script setup lang="ts">
import { computed } from "vue";
import Icon from "@library/Icon";
import NoteBox from "@library/NoteBox";
import OptionCards from "@library/OptionCards";
import Stack from "@library/Stack";
import { projectWays, type LinkWay } from "./projectWays";

const props = defineProps<{ isLocalInstallation: boolean }>();
const way = defineModel<LinkWay | null>({ required: true });
const emit = defineEmits<{ confirm: [way: LinkWay] }>();

const options = computed(() => [
    { ...projectWays.repository, value: "repository", aside: "Not connected", warning: true },
    { ...projectWays.folder, value: "folder", aside: props.isLocalInstallation ? "This computer" : "On a server",
        warning: !props.isLocalInstallation },
    { ...projectWays.cli, value: "cli", aside: "Any machine", warning: false },
] as const);
</script>

<template>
    <Stack data-link-project-ways>
        <OptionCards v-model="way" label="How to link a project" :options="options" @confirm="emit('confirm', $event)">
            <template #icon="{ value }"><Icon :name="projectWays[value].icon" :size="16" /></template>
            <template #aside="{ warning, aside }">
                <span class="inline-flex items-center gap-1" :class="{ 'text-tone-warn': warning }">
                    <template v-if="warning"><Icon name="warn" :size="14" data-option-warning /></template>
                    {{ aside }}
                </span>
            </template>
        </OptionCards>
        <template v-if="way === 'repository'">
            <NoteBox role="status" data-github-unavailable class="bg-raised">
                <template #leading><Icon name="warn" :size="16" class="text-tone-warn" /></template>
                GitHub is not connected. Use Connect using CLI to link a folder.
            </NoteBox>
        </template>
        <template v-if="way === 'folder' && !isLocalInstallation">
            <NoteBox role="status" data-folder-unavailable class="bg-raised">
                <template #leading><Icon name="warn" :size="16" class="text-tone-warn" /></template>
                The journal runs on a server. Use Connect using CLI and run its command in the folder on that machine.
            </NoteBox>
        </template>
    </Stack>
</template>
