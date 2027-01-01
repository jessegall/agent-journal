<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ShownCardData } from "@generated/types/questions";
import PictureWindow from "./PictureWindow.vue";
import ShownPicture from "./ShownPicture.vue";

/**
 * What a question shows: its pictures in a band from edge to edge, and a line that opens each other record. It says when
 * everything has loaded.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shows: readonly ShownCardData[];
    isInCard?: boolean;
}>();

const emit = defineEmits<{
    ready: [isReady: boolean];
}>();

const LINES = {
    document: { icon: "document", type: "questions.frontend.shown.document" },
    artifact: { icon: "page", type: "questions.frontend.shown.artifact" },
    file: { icon: "file", type: "questions.frontend.shown.file" },
} as const;

// ----------[ State ]----------

const loaded = ref(new Set<string>());
const large = ref<number | null>(null);

// ----------[ Computed ]----------

const pictures = computed(() => props.shows.filter((shown) => shown.type === "picture"));
const others = computed(() => props.shows.filter((shown) => shown.type !== "picture"));
const openable = computed(() => pictures.value.filter((picture) => picture.href !== null));

const isReady = computed(() =>
    props.shows.every(({ type, href }) => href !== null && (type !== "picture" || loaded.value.has(href))),
);

const FIGURE = computed(() => (pictures.value.length > 3 ? "@max-[480px]:w-28 @max-[480px]:flex-none" : ""));

const BAND = computed(() => {
    if (pictures.value.length === 1) return "flex justify-center";
    if (pictures.value.length === 2) return "grid grid-cols-2 items-end gap-3";

    const rows = "grid grid-cols-3 items-end gap-3";

    return pictures.value.length > 3 ? `${rows} @max-[480px]:flex @max-[480px]:overflow-x-auto` : rows;
});

// ----------[ Watchers ]----------

watch(isReady, (ready) => emit("ready", ready), { immediate: true });

// ----------[ Methods ]----------

function note(picture: ShownCardData): void {
    if (picture.href !== null) loaded.value = new Set([...loaded.value, picture.href]);
}

function open(picture: ShownCardData): void {
    large.value = openable.value.indexOf(picture);
}

function lineOf({ type }: ShownCardData) {
    return LINES[type as keyof typeof LINES];
}
</script>

<template>
    <div
        class="mb-3 overflow-hidden border-line"
        :class="isInCard ? '-mx-3 border-y' : 'rounded-field border'"
        data-shown-things
    >
        <div v-if="pictures.length > 0" class="bg-hover p-3" :class="BAND">
            <figure v-for="picture in pictures" :key="picture.name + picture.href" class="m-0 min-w-0" :class="FIGURE">
                <ShownPicture
                    :picture="picture"
                    :is-small="pictures.length > 1"
                    @loaded="note(picture)"
                    @open="open(picture)"
                />
                <figcaption v-if="pictures.length > 1" class="truncate pt-1 text-small text-text-3">
                    {{ picture.name }}
                </figcaption>
            </figure>
        </div>
        <ul v-if="others.length > 0" class="m-0 list-none p-0">
            <li v-for="shown in others" :key="shown.name + shown.href" class="border-t border-line first:border-t-0">
                <component
                    :is="shown.href === null ? 'span' : shown.type === 'file' ? 'a' : Link"
                    :href="shown.href ?? undefined"
                    class="flex items-center gap-2 px-3 py-2 text-body text-text"
                    :class="{ 'hover:bg-hover': shown.href !== null }"
                    data-shown-line
                >
                    <Icon :name="lineOf(shown).icon" />
                    <span class="min-w-0 flex-1 truncate">{{ shown.name }}</span>
                    <span class="text-small text-text-3">
                        {{
                            translate(
                                shown.href === null
                                    ? "questions.frontend.shown.no_longer_available"
                                    : lineOf(shown).type,
                            )
                        }}
                    </span>
                </component>
            </li>
        </ul>
        <PictureWindow v-model="large" :pictures="openable" />
    </div>
</template>
