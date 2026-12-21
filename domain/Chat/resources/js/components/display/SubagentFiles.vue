<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { SubagentFileData } from "@generated/types/chat";
import SubagentFile from "../list/SubagentFile.vue";

/**
 * The files a subagent changed, each opening to its changes, under the lines it added and removed in all.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: SubagentFileData[];
}>();

// ----------[ Computed ]----------

const added = computed(() => props.files.reduce((sum, file) => sum + file.added, 0));
const removed = computed(() => props.files.reduce((sum, file) => sum + file.removed, 0));
</script>

<template>
    <div data-subagent-files>
        <p class="flex gap-2 px-6 pt-3 pb-2 text-small text-text-3 tabular-nums">
            <span>{{ translate("chat.frontend.display.subagent_files.count", { count: files.length }) }}</span>
            <span class="text-tone-good">+{{ added }}</span>
            <span class="text-danger">−{{ removed }}</span>
        </p>
        <ul class="border-t border-line">
            <template v-for="file in files" :key="file.path"><SubagentFile :file="file" /></template>
        </ul>
    </div>
</template>
