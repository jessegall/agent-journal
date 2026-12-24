<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { DashboardFileBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import DashboardValueText from "./DashboardValueText.vue";

/**
 * A file of the project with its line, and Copy for its path.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardFileBlockData;
}>();
</script>

<template>
    <div
        class="flex h-9 min-w-0 items-center gap-2.5 rounded-card border border-border pr-1.5 pl-3 text-body"
        data-dashboard-file
    >
        <Icon name="file" :size="14" class="flex-none text-text-3" />
        <span class="min-w-0 flex-1"><DashboardValueText :value="block.path" type="path" /></span>
        <template v-if="block.line !== null">
            <span class="flex-none text-small text-text-3">
                {{ translate("plugins.frontend.dashboard.line", { line: block.line }) }}
            </span>
        </template>
        <CopyButton :text="block.path" />
    </div>
</template>
