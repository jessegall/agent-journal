<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import type { TagShowPage } from "@generated/types/tags";
import { translate } from "@shared/translate";
import TagGroup from "./TagGroup.vue";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A tag beside the list: its name, then the newest records of each sort that have it, with the way to all of a sort
 * where there are more.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<TagShowPage, "reader" | "groups">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <div class="flex flex-col gap-6 px-6 pt-5 pb-7" data-tag-groups>
                <template v-for="group in groups" :key="group.section.title">
                    <TagGroup :group="group" />
                </template>
                <template v-if="groups.length === 0">
                    <p class="text-body text-text-3">{{ translate("tags.frontend.reader.nothing") }}</p>
                </template>
            </div>
        </template>
    </RecordReader>
</template>
