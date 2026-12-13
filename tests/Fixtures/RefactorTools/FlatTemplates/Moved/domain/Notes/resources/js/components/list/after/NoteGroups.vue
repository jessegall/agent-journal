<script setup lang="ts">
import { computed, ref } from "vue";
import NoteGroup from "./NoteGroup.vue";
import type { NoteGroupData, NoteLineData } from "@/generated/types/notes";

/**
 * The notes of a page in groups, each line with its mark.
 */
const props = defineProps<{ groups: NoteGroupData[]; emptyText: string }>();

const openKey = ref<string | null>(null);
const hasGroups = computed(() => props.groups.length > 0);

function choose(line: NoteLineData): void {
    openKey.value = line.key;
}
</script>

<template>
    <section>
        <template v-if="hasGroups">
            <ol>
                <template v-for="group in groups" :key="group.title">
                    <li data-note-group>
                        <NoteGroup :group="group" :open-key="openKey" @choose="choose" />
                    </li>
                </template>
            </ol>
        </template>
        <p>{{ emptyText }}</p>
    </section>
</template>
