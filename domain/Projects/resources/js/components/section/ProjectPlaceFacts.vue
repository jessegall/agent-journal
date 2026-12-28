<script setup lang="ts">
import CopyableText from "@components/display/CopyableText.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import ProjectPlaceCommit from "./ProjectPlaceCommit.vue";
import type { ProjectPlaceData } from "@generated/types/projects";

/**
 * What one place of a project is: its name and state, where the files are in it, the commit they come from and the space
 * they take.
 */

// ----------[ Setup ]----------

defineProps<{
    place: ProjectPlaceData;
}>();
</script>

<template>
    <div class="min-w-0 flex-1 basis-40">
        <p class="flex min-h-5 flex-wrap items-center gap-x-2.5">
            <span class="font-medium wrap-anywhere text-text" v-text="place.name" />
            <template v-if="place.state">
                <StateBadge :label="place.state.label" :tone="place.state.tone" is-still />
            </template>
        </p>
        <template v-if="place.location">
            <p class="font-mono text-small wrap-anywhere text-text-2" v-text="place.location" />
        </template>
        <template v-if="place.note">
            <p class="text-small text-pretty text-text-3" v-text="place.note" />
        </template>
        <template v-if="place.commit">
            <ProjectPlaceCommit :commit="place.commit" />
        </template>
        <template v-if="place.command">
            <p class="flex flex-wrap items-center gap-x-2 text-small text-text-3">
                {{ place.command.label }}
                <CopyableText :text="place.command.value" />
            </p>
        </template>
        <template v-if="place.space">
            <UsageBar class="mt-1.5 max-w-70" v-bind="place.space" small />
        </template>
    </div>
</template>
