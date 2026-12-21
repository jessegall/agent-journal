<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import Chip from "@components/display/Chip.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import type { ProjectRowData } from "@generated/types/projects";

/**
 * One row of a section: what it is with its state, a line under it, and a value or its actions at the end. A row about a
 * record is a link to it, whole. Where there is no room its actions stand under the words.
 */

// ----------[ Setup ]----------

defineProps<{
    row: ProjectRowData;
    isOutlined?: boolean;
}>();
</script>

<template>
    <li
        class="relative flex min-h-9 flex-wrap items-center gap-x-3 gap-y-2 py-2 text-body pointer-coarse:min-h-11"
        :class="{ 'hover:bg-hover': row.href }"
        data-project-row
    >
        <template v-if="row.icon"><Icon :name="row.icon" :size="15" class="flex-none text-text-3" /></template>
        <div class="min-w-0 flex-1 basis-40">
            <div class="flex flex-wrap items-center gap-x-2.5">
                <template v-if="row.href">
                    <Link
                        :href="row.href"
                        class="min-w-0 truncate text-text after:absolute after:inset-0"
                        v-text="row.text"
                    />
                </template>
                <template v-else>
                    <span class="font-medium wrap-anywhere text-text" v-text="row.text" />
                </template>
                <template v-if="row.badge">
                    <Chip variant="faint" :title="row.badge.hint" data-item-badge>{{ row.badge.label }}</Chip>
                </template>
                <template v-if="row.state">
                    <StateBadge :label="row.state.label" :tone="row.state.tone" is-still />
                </template>
            </div>
            <template v-if="row.line">
                <p class="text-small wrap-anywhere text-pretty text-text-3" v-text="row.line" />
            </template>
        </div>
        <template v-if="row.note">
            <span class="max-w-1/2 flex-none truncate text-small text-text-3" :title="row.note" v-text="row.note" />
        </template>
        <template v-if="row.actions.length > 0">
            <div class="flex flex-none gap-1">
                <template v-for="action in row.actions" :key="action.label">
                    <PageActionButton :action="action" :is-outlined="isOutlined" size="touch" />
                </template>
            </div>
        </template>
    </li>
</template>
