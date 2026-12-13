<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { NoteGroupData, NoteLineData } from "@/generated/types/notes";

/**
 * The notes of a page in groups, each line with its mark.
 */
const props = defineProps<{ groups: NoteGroupData[]; emptyText: string }>();

const openKey = ref<string | null>(null);
// The text beside a line that is done.
const DONE_LABEL = "Done";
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
                        <h3>{{ group.title }}</h3>
                        <template v-for="line in group.lines" :key="line.key">
                            <p :class="{ open: openKey === line.key }" @click="choose(line)">
                                {{ line.text }}
                                <template v-if="line.isDone">
                                    <span><Icon name="tick" />{{ DONE_LABEL }}</span>
                                </template>
                            </p>
                        </template>
                    </li>
                </template>
            </ol>
        </template>
        <p>{{ emptyText }}</p>
    </section>
</template>
