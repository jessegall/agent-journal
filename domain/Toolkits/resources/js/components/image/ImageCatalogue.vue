<script setup lang="ts">
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SearchField from "@components/form/SearchField.vue";
import { translate } from "@shared/translate";
import type { CustomToolData, ImageShowPage, ImageToolkitData } from "@generated/types/toolkits";
import CatalogueToolkit from "./CatalogueToolkit.vue";
import CustomToolForm from "./CustomToolForm.vue";

/**
 * Everything that can go in an image, searched by name and command, and the form of a tool that is written here.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ImageShowPage, "image" | "imageCatalogue" | "imageLinks">>();

const emit = defineEmits<{
    add: [key: string];
    back: [];
}>();

const draft = defineModel<CustomToolData | null>("draft", { required: true });

// ----------[ State ]----------

const search = ref("");
const draftNumber = ref(0);

// ----------[ Computed ]----------

const groups = computed(() => {
    const words = search.value.trim().toLowerCase();

    return props.imageCatalogue
        .map((group) => ({ ...group, toolkits: group.toolkits.filter((toolkit) => matches(toolkit, words)) }))
        .filter((group) => group.toolkits.length > 0);
});

// ----------[ Watchers ]----------

watch(draft, () => draftNumber.value++);

// ----------[ Methods ]----------

function matches(toolkit: ImageToolkitData, words: string): boolean {
    return words === "" || `${toolkit.name} ${toolkit.commands}`.toLowerCase().includes(words);
}

function writeNewTool(): void {
    draft.value = {
        name: search.value.trim(),
        lines: translate("toolkits.frontend.image_editor.new_tool_lines"),
        check: "",
    };
}
</script>

<template>
    <aside
        class="w-full flex-col gap-3 overflow-y-auto border-line px-4 py-5 @3xl:w-80 @3xl:border-l"
        scroll-region
        data-image-catalogue
    >
        <div class="-ml-2 flex items-center gap-1 @3xl:hidden">
            <IconButton
                icon="back"
                :label="translate('core.frontend.words.back')"
                data-image-back
                @click="emit('back')"
            />
            <h3 class="truncate font-semibold">
                {{ translate("toolkits.frontend.image_editor.add_to", { name: image.name }) }}
            </h3>
        </div>
        <h3 class="hidden text-small font-semibold text-text-2 @3xl:block">
            {{ translate("toolkits.frontend.image_editor.catalogue") }}
        </h3>
        <SearchField v-model="search" :label="translate('toolkits.frontend.image_editor.search')" />
        <template v-for="group in groups" :key="group.label">
            <div class="flex flex-col gap-1" data-catalogue-group>
                <h4 class="px-2 text-badge text-text-3">{{ group.label }}</h4>
                <template v-for="toolkit in group.toolkits" :key="toolkit.key">
                    <CatalogueToolkit
                        :toolkit="toolkit"
                        :is-added="image.toolkitKeys.includes(toolkit.key)"
                        @add="emit('add', $event)"
                    />
                </template>
            </div>
        </template>
        <template v-if="groups.length === 0">
            <p class="px-2 text-small text-text-3">
                {{ translate("toolkits.frontend.image_editor.no_match") }}
            </p>
        </template>
        <template v-if="draft">
            <CustomToolForm
                :key="draftNumber"
                :draft="draft"
                :save-href="imageLinks.saveToolHref"
                :test-href="imageLinks.testToolHref"
                :test="image.test"
                @close="draft = null"
            />
        </template>
        <template v-else>
            <SecondaryButton size="small" data-new-tool @click="writeNewTool">
                {{ translate("toolkits.frontend.image_editor.new_tool") }}
            </SecondaryButton>
        </template>
    </aside>
</template>
