<script setup lang="ts">
import { computed, ref } from "vue";
import ShowMoreLine from "@components/list/ShowMoreLine.vue";
import type { EarlierInstallPartData } from "@generated/types/projects";
import { translate } from "@shared/translate";
import EarlierInstallPart from "./EarlierInstallPart.vue";

/**
 * The folders an earlier install left, the newest first: the first few, and all of them once asked.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    parts: EarlierInstallPartData[];
}>();

const FIRST_SHOWN = 10;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const shownParts = computed(() => (isWhole.value ? props.parts : props.parts.slice(0, FIRST_SHOWN)));
const hiddenCount = computed(() => props.parts.length - shownParts.value.length);

// ----------[ Methods ]----------

function showAll(): void {
    isWhole.value = true;
}
</script>

<template>
    <ul class="pb-2">
        <template v-for="part in shownParts" :key="part.key">
            <li><EarlierInstallPart :part="part" /></li>
        </template>
        <template v-if="hiddenCount > 0">
            <li>
                <ShowMoreLine
                    :label="translate('projects.frontend.unused_files.more', { count: hiddenCount })"
                    @click="showAll"
                />
            </li>
        </template>
    </ul>
</template>
