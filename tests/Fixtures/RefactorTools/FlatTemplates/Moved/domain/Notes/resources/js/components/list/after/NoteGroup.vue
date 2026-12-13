<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { NoteGroupData, NoteLineData } from "@/generated/types/notes";

/**
 * One group of notes.
 */
defineProps<{ group: NoteGroupData; openKey: string | null }>();
const emit = defineEmits<{ choose: [line: NoteLineData] }>();

// The text beside a line that is done.
const DONE_LABEL = "Done";
</script>

<template>
    <h3>{{ group.title }}</h3>
    <template v-for="line in group.lines" :key="line.key">
        <p :class="{ open: openKey === line.key }" @click="emit('choose', line)">
            {{ line.text }}
            <template v-if="line.isDone">
                <span><Icon name="tick" />{{ DONE_LABEL }}</span>
            </template>
        </p>
    </template>
</template>
