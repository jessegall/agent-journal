<script setup lang="ts">
import { computed } from "vue";
import ActionCard from "@components/list/ActionCard.vue";
import type { InstallationData } from "@generated/types/web";
import type { LinkWay } from "./projectWays";

/**
 * The ways to link a project, one card each, as the setups design draws them: choosing one opens it at once. A
 * journal on this machine offers Choose a folder, a server a local project of the owner's machine.
 */
const props = defineProps<{ isLocalInstallation: boolean; labels: InstallationData["projectConnection"] }>();
const emit = defineEmits<{ open: [way: LinkWay] }>();

const ways = computed<LinkWay[]>(() => (props.isLocalInstallation ? ["repository", "folder"] : ["repository", "cli"]));
</script>

<template>
    <p class="text-small text-text-2">{{ labels.question }}</p>
    <nav class="flex flex-col gap-2.5" :aria-label="labels.question" data-link-project-ways>
        <template v-for="way in ways" :key="way">
            <ActionCard
                :icon="labels[way].icon"
                :title="labels[way].title"
                :line="labels[way].description"
                :data-way="way"
                @click="emit('open', way)"
            />
        </template>
    </nav>
</template>
