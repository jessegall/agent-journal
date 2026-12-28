<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { ProjectCommitData } from "@generated/types/projects";

/**
 * The branch and the commit the files of a place were taken from; the branch alone for a repository without a commit.
 */

// ----------[ Setup ]----------

defineProps<{
    commit: ProjectCommitData;
}>();
</script>

<template>
    <p class="mt-0.5 flex items-center gap-1.5 text-small" data-project-commit>
        <Icon name="branch" :size="13" class="flex-none text-text-3" />
        <span class="min-w-0 truncate font-medium text-text" v-text="commit.branch" />
        <template v-if="commit.commit">
            <code class="font-mono text-badge text-text-3" v-text="commit.commit" />
        </template>
    </p>
</template>
