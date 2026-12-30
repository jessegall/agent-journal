<script setup lang="ts">
import { computed } from "vue";
import type { ReleaseWordsData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * Every word each file of a copy sends out, with where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: ReleaseWordsData[];
}>();

// ----------[ Computed ]----------

const named = computed(() =>
    props.files.map((file) => ({
        ...file,
        words: file.words.map((word) => ({ ...word, place: placeOf(word.where) })),
    })),
);

// ----------[ Methods ]----------

/** The place of words: the text, a style, or the name of the attribute as it is. */
function placeOf(where: string): string {
    if (where === "text") return translate("artifacts.frontend.review.where_text");

    return where === "style" ? translate("artifacts.frontend.review.where_style") : where;
}
</script>

<template>
    <div class="flex flex-col gap-3" data-release-words>
        <template v-for="file in named" :key="file.position">
            <section class="flex flex-col gap-1">
                <h4 class="m-0 text-field font-medium text-text">{{ file.caption }}</h4>
                <ul class="m-0 max-h-72 list-none overflow-auto rounded-control border border-line p-2">
                    <template v-for="(word, at) in file.words" :key="at">
                        <li class="flex gap-2 text-small wrap-anywhere">
                            <span class="w-20 flex-none text-text-3">{{ word.place }}</span>
                            <span class="min-w-0 text-text" dir="auto">{{ word.words }}</span>
                        </li>
                    </template>
                </ul>
            </section>
        </template>
    </div>
</template>
