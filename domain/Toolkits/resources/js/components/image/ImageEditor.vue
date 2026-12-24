<script setup lang="ts">
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import QuietField from "@components/form/QuietField.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { translate } from "@shared/translate";
import type { CustomToolData, ImageShowPage, ImageToolkitData } from "@generated/types/toolkits";
import { useImageChange } from "../../composables/imageChanges";
import CatalogueToolkit from "./CatalogueToolkit.vue";
import CustomToolForm from "./CustomToolForm.vue";
import ImageToolkitBlock from "./ImageToolkitBlock.vue";

/**
 * An image beside its list, edited where it stands under a record's header: its name, state and the profiles that use it,
 * its toolkits as blocks, and the catalogue beside them to drag or add from. A change saves at once and shows with Undo
 * and Build; nothing builds by itself. A failed build shows why, with Edit tool for a custom tool and Retry, while
 * profiles keep its last good build. Without room beside it, Add toolkit opens the catalogue in place of the image.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ImageShowPage, "image">>();

defineOptions({
    inheritAttrs: false,
});

const NEW_TOOL_LINES = "RUN apt-get update && apt-get install -y --no-install-recommends ";

// ----------[ State ]----------

const search = ref("");
const isOver = ref(false);
const isCataloguing = ref(false);
const draft = ref<CustomToolData | null>(null);
const draftNumber = ref(0);

// ----------[ Composables ]----------

const { isSending, error, send } = useImageChange();

// ----------[ Computed ]----------

const keys = computed(() => props.image.toolkits.map((toolkit) => toolkit.key));

const groups = computed(() => {
    const words = search.value.trim().toLowerCase();

    return props.image.catalogue
        .map((group) => ({ ...group, toolkits: group.toolkits.filter((toolkit) => matches(toolkit, words)) }))
        .filter((group) => group.toolkits.length > 0);
});

const imageClass = computed(() => (isCataloguing.value ? "hidden @3xl:flex" : "flex"));

const catalogueClass = computed(() => (isCataloguing.value ? "flex" : "hidden @3xl:flex"));

const dropClass = computed(() => [
    "rounded-card border border-dashed px-3 py-5",
    isOver.value ? "border-border-3 bg-hover" : "border-line",
]);

// ----------[ Methods ]----------

function matches(toolkit: ImageToolkitData, words: string): boolean {
    return words === "" || `${toolkit.name} ${toolkit.commands}`.toLowerCase().includes(words);
}

function saveToolkits(toolkits: string[]): void {
    send(props.image.updateHref, { toolkits });
}

function add(key: string): void {
    if (!keys.value.includes(key)) saveToolkits([...keys.value, key]);
}

function remove(key: string): void {
    saveToolkits(keys.value.filter((held) => held !== key));
}

function undo(): void {
    saveToolkits(props.image.builtKeys);
}

function rename(name: string): void {
    send(props.image.updateHref, { name });
}

function drop(event: DragEvent): void {
    isOver.value = false;

    const key = event.dataTransfer?.getData("text/plain");

    if (key) add(key);
}

function write(tool: CustomToolData): void {
    draft.value = tool;
    draftNumber.value++;
    isCataloguing.value = true;
}

function writeNewTool(): void {
    write({ name: search.value.trim(), lines: NEW_TOOL_LINES, check: "" });
}

function editFailedTool(): void {
    if (props.image.failedTool) write(props.image.failedTool);
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col @container" data-image-editor>
        <div :class="{ 'hidden @3xl:block': isCataloguing }">
            <RecordHeader
                :title="image.name"
                :meta="translate('toolkits.frontend.image_editor.kind')"
                icon="layers"
                :context-menu="image.contextMenu"
                title-on-page="seen"
            />
        </div>
        <div class="flex min-h-0 flex-1 flex-col @3xl:flex-row">
            <section class="min-w-0 flex-1 flex-col gap-4 overflow-y-auto px-6 py-5" :class="imageClass">
                <header class="flex flex-col gap-2">
                    <div class="-mx-2 flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <QuietField
                                :value="image.name"
                                :label="translate('toolkits.frontend.image_editor.name')"
                                @change="rename"
                            />
                        </div>
                        <StateBadge :label="image.state.label" :tone="image.state.tone" />
                    </div>
                    <p class="text-small text-text-3">{{ image.facts }}</p>
                    <p class="text-small text-text-2" data-image-used-by>
                        {{ translate("toolkits.frontend.image_editor.used_by") }}
                        <span class="text-text">
                            {{ image.usedBy.join(", ") || translate("toolkits.frontend.image_editor.no_profiles") }}
                        </span>
                    </p>
                </header>

                <template v-if="image.changes.length > 0">
                    <div class="flex items-center gap-3 rounded-card bg-bg-2 px-3 py-2" data-image-changes>
                        <span class="min-w-0 flex-1 truncate text-small text-text">
                            {{ image.changes.join("   ") }}
                        </span>
                        <GhostButton size="small" :disabled="isSending" data-image-undo @click="undo">
                            {{ translate("toolkits.frontend.image_editor.undo") }}
                        </GhostButton>
                        <PrimaryButton
                            size="small"
                            :disabled="!image.canBuild || isSending"
                            @click="send(image.buildHref)"
                        >
                            {{ translate("toolkits.frontend.image_editor.build") }}
                        </PrimaryButton>
                    </div>
                </template>
                <template v-if="error">
                    <p class="text-small text-danger" role="alert">{{ error }}</p>
                </template>

                <div class="flex flex-col gap-2">
                    <h3 class="text-small font-semibold text-text-2">
                        {{ translate("toolkits.frontend.image_editor.toolkits") }}
                    </h3>
                    <template v-for="toolkit in image.toolkits" :key="toolkit.key">
                        <ImageToolkitBlock :toolkit="toolkit" @remove="remove" />
                    </template>
                    <div
                        class="hidden items-center justify-center gap-2 @3xl:flex"
                        :class="dropClass"
                        data-image-drop
                        @dragover.prevent="isOver = true"
                        @dragleave="isOver = false"
                        @drop.prevent="drop"
                    >
                        <Icon name="plus" :size="14" class="text-text-3" />
                        <span class="text-small text-text-3">
                            {{ translate("toolkits.frontend.image_editor.drop") }}
                        </span>
                    </div>
                    <div class="@3xl:hidden">
                        <SecondaryButton size="small" data-image-add-toolkit @click="isCataloguing = true">
                            {{ translate("toolkits.frontend.image_editor.add_toolkit") }}
                        </SecondaryButton>
                    </div>
                </div>

                <template v-if="image.isBuilding">
                    <div class="flex items-center gap-2 text-small text-text-2" data-image-building>
                        <Icon name="refresh" :size="14" class="animate-spin" />
                        {{ translate("toolkits.frontend.image_editor.building") }}
                    </div>
                </template>
                <template v-if="image.failure">
                    <div class="flex flex-col gap-2 rounded-card border border-line p-3" data-image-failed>
                        <p class="text-small font-semibold text-danger">
                            {{ translate("toolkits.frontend.image_editor.failed") }}
                        </p>
                        <pre class="overflow-x-auto text-small text-text">{{ image.failure }}</pre>
                        <p class="text-small text-text-3">{{ translate("toolkits.frontend.image_editor.keeps") }}</p>
                        <div class="flex gap-2">
                            <template v-if="image.failedTool">
                                <SecondaryButton size="small" data-image-edit-tool @click="editFailedTool">
                                    {{ translate("toolkits.frontend.image_editor.edit_tool") }}
                                </SecondaryButton>
                            </template>
                            <template v-if="image.retryHref">
                                <GhostButton size="small" :disabled="isSending" @click="send(image.retryHref)">
                                    {{ translate("core.frontend.words.retry") }}
                                </GhostButton>
                            </template>
                        </div>
                    </div>
                </template>
                <template v-else-if="image.changes.length === 0 && image.canBuild">
                    <div>
                        <SecondaryButton size="small" :disabled="isSending" @click="send(image.buildHref)">
                            {{ translate("toolkits.frontend.image_editor.rebuild") }}
                        </SecondaryButton>
                    </div>
                </template>
            </section>

            <aside
                class="w-full flex-col gap-3 overflow-y-auto border-line px-4 py-5 @3xl:w-80 @3xl:border-l"
                :class="catalogueClass"
                data-image-catalogue
            >
                <div class="-ml-2 flex items-center gap-1 @3xl:hidden">
                    <IconButton
                        icon="back"
                        :label="translate('core.frontend.words.back')"
                        data-image-back
                        @click="isCataloguing = false"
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
                            <CatalogueToolkit :toolkit="toolkit" @add="add" />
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
                        :save-href="image.saveToolHref"
                        :test-href="image.testToolHref"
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
        </div>
    </div>
</template>
