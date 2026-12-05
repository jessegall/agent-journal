<script setup lang="ts">
import { computed } from "vue";
import ActionCard from "@components/list/ActionCard.vue";
import { projectWays, type LinkWay } from "./projectWays";

/**
 * The ways to link a project, one card each, as the setups design draws them: choosing one opens it at once. A
 * journal on this machine offers Choose a folder, a server a local project of the owner's machine.
 */
const props = defineProps<{ isLocalInstallation: boolean }>();
const emit = defineEmits<{ open: [way: LinkWay] }>();

const ways = computed<LinkWay[]>(() => (props.isLocalInstallation ? ["repository", "folder"] : ["repository", "cli"]));
</script>

<template>
    <p class="text-small text-text-2">Where is your project?</p>
    <nav class="flex flex-col gap-2.5" aria-label="Where is your project?" data-link-project-ways>
        <template v-for="way in ways" :key="way">
            <ActionCard
                :icon="projectWays[way].icon"
                :title="projectWays[way].title"
                :line="projectWays[way].description"
                :data-way="way"
                @click="emit('open', way)"
            />
        </template>
    </nav>
</template>
