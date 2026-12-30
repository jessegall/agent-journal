<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, reactive, ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import type { ReleaseReviewData, ReleaseWordsData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import ReleaseFile from "./ReleaseFile.vue";
import ReleaseWords from "./ReleaseWords.vue";

/**
 * A copy that is ready to be approved: its title, each file at the size it is seen in, and every word that goes out. It
 * counts which frames opened, from the start again after each change, and says when all did.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    copy: ReleaseReviewData;
    words?: ReleaseWordsData[];
}>();

const emit = defineEmits<{
    reviewed: [manifest: string | null];
}>();

// ----------[ State ]----------

const title = ref(props.copy.title);
const captions = reactive(props.copy.files.map((file) => file.caption));
const opened = ref(new Set<number>());
const isAsking = ref(false);

// ----------[ Computed ]----------

const isChanged = computed(
    () => title.value !== props.copy.title || props.copy.files.some((file, at) => file.caption !== captions[at]),
);

const isAllOpened = computed(() => props.copy.files.length > 0 && opened.value.size === props.copy.files.length);

/** What the person has looked at whole: the manifest of the copy, once every frame of it opened unchanged. */
const reviewed = computed(() => (isAllOpened.value && !isChanged.value ? props.copy.manifest : null));

// ----------[ Watchers ]----------

watch(
    () => props.copy.manifest,
    () => {
        opened.value = new Set();
        title.value = props.copy.title;
        props.copy.files.forEach((file, at) => (captions[at] = file.caption));
    },
);

watch(reviewed, (manifest) => emit("reviewed", manifest), { immediate: true });

// ----------[ Methods ]----------

function open(position: number): void {
    opened.value = new Set(opened.value).add(position);
}

function save(): void {
    router.post(
        props.copy.labelsHref,
        { title: title.value, captions: [...captions] },
        { preserveScroll: true, preserveState: true },
    );
}

function showWords(): void {
    isAsking.value = true;
    router.reload({ only: ["words"] });
}
</script>

<template>
    <div class="flex flex-col gap-4" data-release-review>
        <ul class="m-0 flex list-disc flex-col gap-0.5 pl-5 text-field text-text-2">
            <li>{{ translate("artifacts.frontend.review.saved_copies") }}</li>
            <li>{{ translate("artifacts.frontend.review.hidden") }}</li>
            <template v-if="copy.holdsSystem">
                <li data-release-system>{{ translate("artifacts.frontend.review.system") }}</li>
            </template>
        </ul>
        <label class="flex flex-col gap-1">
            <span class="text-small text-text-3">{{ translate("artifacts.frontend.review.title") }}</span>
            <Input v-model="title" maxlength="80" data-release-title />
        </label>
        <template v-for="(file, at) in copy.files" :key="`${copy.manifest}-${file.position}`">
            <ReleaseFile v-model:caption="captions[at]" :file="file" @open="open(file.position)" />
        </template>
        <div class="flex flex-wrap items-center gap-2.5">
            <SecondaryButton :disabled="!isChanged" data-release-save @click="save">
                {{ translate("artifacts.frontend.review.save") }}
            </SecondaryButton>
            <SecondaryButton data-release-ask-words @click="showWords">
                {{ translate("artifacts.frontend.review.words") }}
            </SecondaryButton>
            <span class="text-field text-text-2" data-release-progress>
                {{
                    isAllOpened
                        ? translate("artifacts.frontend.review.all_opened")
                        : translate("artifacts.frontend.review.opened", {
                              opened: opened.size,
                              total: copy.files.length,
                          })
                }}
            </span>
        </div>
        <template v-if="isAsking && words"><ReleaseWords :files="words" /></template>
    </div>
</template>
