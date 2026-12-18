<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref } from "vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import ReaderColumns from "@components/layout/ReaderColumns.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { translate } from "@shared/translate";
import AddToolkitDialog from "../../../../../Toolkits/resources/js/exports/AddToolkitDialog.vue";
import ImageBase from "./ImageBase.vue";
import NewImageBar from "./NewImageBar.vue";
import ImageStack from "./ImageStack.vue";
import ToolkitChooser from "../../../../../Toolkits/resources/js/exports/ToolkitChooser.vue";
import ToolkitDragGhost from "../../../../../Toolkits/resources/js/exports/ToolkitDragGhost.vue";
import { useImageStack } from "../../../../../Toolkits/resources/js/exports/useImageStack";
import type { NewImageData } from "@/generated/types/profiles";
import type { AddableToolkitsData } from "../../../../../Toolkits/resources/js/exports/types";

/**
 * A new image in two halves: the profile it is for above an empty drop area, and the toolkits to choose from beside it. Create opens
 * the image of that profile with the toolkits on it, ready to save.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    newImage: NewImageData;
    addable?: AddableToolkitsData;
}>();

const NEW_IMAGE = "new";

// ----------[ State ]----------

const profileHref = ref<string | null>(null);
const isAdding = ref(false);

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const options = computed(() =>
    props.newImage.profiles.map((profile) => ({ value: profile.href, label: profile.label })),
);

const newProfile = computed(() => (props.newImage.profiles.length === 0 ? props.newImage.newProfile : null));
const isReady = computed(() => profileHref.value !== null && stack.blocks.value.length > 0);

const missing = computed(() => {
    if (props.newImage.profiles.length === 0) return translate("toolkits.frontend.image.every_profile");

    return isReady.value ? "" : translate("toolkits.frontend.image.create_needs");
});

// ----------[ Lifecycle ]----------

stack.open(NEW_IMAGE, []);
onBeforeUnmount(stack.close);

// ----------[ Methods ]----------

function create(): void {
    const href = profileHref.value;

    if (href === null) return;

    stack.moveTo(href.split("/").pop() ?? "");
    router.visit(href);
}
</script>

<template>
    <article class="flex h-full min-h-0 flex-col" data-new-image>
        <RecordHeader
            icon="layers"
            :meta="translate('toolkits.frontend.image.eyebrow')"
            :title="newImage.title"
            :facts="[]"
            :is-bar="false"
        />
        <ReaderColumns class="flex-1" side-width="half" is-side-hidden-when-narrow>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <div class="flex flex-col gap-5 px-6 pt-5 pb-7 @max-2xl:px-3">
                    <div class="flex flex-col gap-1.5">
                        <FieldLabel for="new-image-profile">{{ newImage.profileLabel }}</FieldLabel>
                        <Select
                            id="new-image-profile"
                            v-model="profileHref"
                            :placeholder="newImage.profilePlaceholder"
                            :options="options"
                            data-new-image-profile
                        />
                        <FieldNote tone="hint">{{ newImage.profileHint }}</FieldNote>
                    </div>
                    <ImageStack :blocks="stack.blocks.value" @add="isAdding = true">
                        <ImageBase :line="newImage.baseLine" :commands="newImage.baseCommands" />
                    </ImageStack>
                </div>
            </div>
            <template v-if="addable" #facts>
                <ToolkitChooser :addable="addable" />
            </template>
        </ReaderColumns>
        <NewImageBar
            :missing="missing"
            :new-profile="newProfile"
            :list-href="newImage.listHref"
            :is-ready="isReady"
            @create="create"
        />
        <ToolkitDragGhost />
        <template v-if="isAdding">
            <AddToolkitDialog :addable="addable" @close="isAdding = false" />
        </template>
    </article>
</template>
