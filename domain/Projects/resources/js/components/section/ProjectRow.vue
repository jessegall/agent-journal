<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Chip from "@components/display/Chip.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { ProjectRowData } from "@generated/types/projects";

/**
 * One row of a section: what it is with its state, a line under it, and a value or its actions at the end. A row about a
 * record is a link to it.
 */

// ----------[ Setup ]----------

defineProps<{
    row: ProjectRowData;
    isOutlined?: boolean;
}>();
</script>

<template>
    <SectionLine :icon="row.icon" :name="row.text" :line="row.line" :href="row.href" data-project-row>
        <template #marks>
            <template v-if="row.badge">
                <Chip variant="faint" :title="row.badge.hint" data-item-badge>{{ row.badge.label }}</Chip>
            </template>
            <template v-if="row.state">
                <StateBadge :label="row.state.label" :tone="row.state.tone" is-still />
            </template>
        </template>
        <template v-if="row.note">
            <span class="max-w-60 truncate text-small text-text-3" :title="row.note" v-text="row.note" />
        </template>
        <template v-if="row.actions.length > 0">
            <div class="flex flex-none gap-1">
                <template v-for="action in row.actions" :key="action.label">
                    <PageActionButton :action="action" :is-outlined="isOutlined" size="touch" />
                </template>
            </div>
        </template>
    </SectionLine>
</template>
