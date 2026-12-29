<script setup lang="ts">
import { computed } from "vue";
import LevelMark from "@components/display/LevelMark.vue";
import ReaderPartMenu from "@components/reader/ReaderPartMenu.vue";
import { glanceOf } from "@components/reader/readerFacts";
import type { RecordReaderData } from "@/generated/types/core";
import { chosenAmong } from "@shared/askedActions";

/**
 * What counts of a record whose details are hidden, on the line under its title: the value of its first setting, such as
 * the priority, who or what it belongs to, and the button of what a domain adds to its text.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
}>();

// ----------[ Computed ]----------

const setting = computed(() => props.reader.settings.at(0));
const value = computed(() => chosenAmong(setting.value?.choices ?? []));
const words = computed(() => glanceOf(props.reader));
</script>

<template>
    <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 max-[760px]:hidden" data-reader-glance>
        <template v-if="value">
            <span class="inline-flex items-center gap-1.5">
                <template v-if="setting?.mark">
                    <LevelMark :mark="setting.mark" :level="value.level" />
                </template>
                {{ value.label }}
            </span>
        </template>
        <template v-if="words">
            <span class="min-w-0 truncate">{{ words }}</span>
        </template>
        <template v-if="reader.textPart"><ReaderPartMenu :part="reader.textPart" /></template>
    </span>
</template>
