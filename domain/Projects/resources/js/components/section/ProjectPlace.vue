<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import Icon from "@components/icon/Icon.vue";
import type { ProjectPlaceData } from "@generated/types/projects";

/**
 * One place the files of a project are in, with a line down to the next one and what goes between the two on it. A place
 * without files has a dashed frame.
 */

// ----------[ Setup ]----------

defineProps<{
    place: ProjectPlaceData;
    isLast: boolean;
}>();
</script>

<template>
    <li class="relative flex gap-3" :data-project-place="place.key">
        <template v-if="!isLast">
            <span class="absolute top-9 bottom-1 left-4 w-px bg-border-3" aria-hidden="true" />
        </template>
        <span
            class="grid size-8 flex-none place-items-center rounded-field border border-border-2 bg-bg"
            :class="place.isEmpty ? 'border-dashed text-text-3' : 'text-text-2'"
        >
            <Icon :name="place.icon" :size="16" />
        </span>
        <div class="min-w-0 flex-1 text-body">
            <div class="flex flex-wrap items-start gap-x-3 gap-y-2">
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
                        <p class="mt-0.5 flex items-center gap-1.5 text-small" data-project-commit>
                            <Icon name="branch" :size="13" class="flex-none text-text-3" />
                            <span class="min-w-0 truncate font-medium text-text" v-text="place.commit.branch" />
                            <code class="font-mono text-badge text-text-3" v-text="place.commit.commit" />
                        </p>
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
                <template v-if="place.actions.length > 0">
                    <div class="flex flex-none flex-wrap gap-1">
                        <template v-for="action in place.actions" :key="action.label">
                            <PageActionButton :action="action" size="touch" />
                        </template>
                    </div>
                </template>
            </div>
            <template v-if="!isLast">
                <div class="flex min-h-7 flex-wrap items-center gap-1.5 py-2 pointer-coarse:gap-2" data-project-moves>
                    <template v-for="action in place.moves?.actions" :key="action.label">
                        <PageActionButton :action="action" size="touch" />
                    </template>
                    <template v-if="place.moves?.line">
                        <span class="text-small text-text-3" v-text="place.moves.line" />
                    </template>
                </div>
            </template>
        </div>
    </li>
</template>
