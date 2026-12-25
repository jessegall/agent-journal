<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import LandingLines from "@components/list/LandingLines.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { TagShowPage } from "@generated/types/tags";
import { translate } from "@shared/translate";

/**
 * A tag beside the list: its name, then the newest records of each sort that have it, with the way to all of a sort
 * where there are more.
 */

// ----------[ Setup ]----------

defineProps<Pick<TagShowPage, "reader" | "groups">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <RecordReader :reader="reader">
        <template #main>
            <div class="flex flex-col gap-6 px-6 pt-5 pb-7" data-tag-groups>
                <template v-for="group in groups" :key="group.section.title">
                    <div>
                        <LandingLines :section="group.section" />
                        <template v-if="group.all">
                            <Link
                                :href="group.all.href"
                                class="mt-2 inline-flex min-h-8 items-center gap-2 rounded-control text-field text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                                data-all-of-sort
                            >
                                {{ group.all.label }}
                                <Icon name="arrow" :size="13" />
                            </Link>
                        </template>
                    </div>
                </template>
                <template v-if="groups.length === 0">
                    <p class="text-body text-text-3">{{ translate("tags.frontend.reader.nothing") }}</p>
                </template>
            </div>
        </template>
    </RecordReader>
</template>
