<script setup lang="ts">
import { computed, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import QuietField from "@components/form/QuietField.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ImageShowPage, ImageToolkitData } from "@generated/types/toolkits";
import { useImageChange } from "../../composables/imageChanges";
import CatalogueToolkit from "./CatalogueToolkit.vue";
import CustomToolForm from "./CustomToolForm.vue";
import ImageToolkitBlock from "./ImageToolkitBlock.vue";

/**
 * An image beside its list, edited where it stands: its name, state and the profiles that use it on top, its toolkits as
 * blocks, and the catalogue beside them to drag or add from. A change saves at once and shows in a bar with Undo and
 * Build; nothing builds by itself. A failed build shows why, with Retry, while profiles keep its last good build.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<Required<ImageShowPage>, "image">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const search = ref("");
const isOver = ref(false);
const isWriting = ref(false);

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

function rename(name: string): void {
    send(props.image.updateHref, { name });
}

function drop(event: DragEvent): void {
    isOver.value = false;

    const key = event.dataTransfer?.getData("text/plain");

    if (key) add(key);
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col @container" data-image-editor>
        <div class="flex min-h-0 flex-1 flex-col @3xl:flex-row">
            <section class="flex min-w-0 flex-1 flex-col gap-4 overflow-y-auto px-6 py-5">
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

                <div
                    v-if="image.changes.length > 0"
                    class="flex items-center gap-3 rounded-card bg-bg-2 px-3 py-2"
                    data-image-changes
                >
                    <span class="min-w-0 flex-1 truncate text-small text-text">{{ image.changes.join("   ") }}</span>
                    <PrimaryButton size="small" :disabled="!image.canBuild || isSending" @click="send(image.buildHref)">
                        {{ translate("toolkits.frontend.image_editor.build") }}
                    </PrimaryButton>
                </div>
                <p v-if="error" class="text-small text-danger" role="alert">{{ error }}</p>

                <div class="flex flex-col gap-2">
                    <h3 class="text-small font-semibold text-text-2">
                        {{ translate("toolkits.frontend.image_editor.toolkits") }}
                    </h3>
                    <ImageToolkitBlock
                        v-for="toolkit in image.toolkits"
                        :key="toolkit.key"
                        :toolkit="toolkit"
                        @remove="remove"
                    />
                    <div
                        class="flex items-center justify-center gap-2 rounded-card border border-dashed px-3 py-5 text-small text-text-3"
                        :class="isOver ? 'border-border-3 bg-hover' : 'border-line'"
                        data-image-drop
                        @dragover.prevent="isOver = true"
                        @dragleave="isOver = false"
                        @drop.prevent="drop"
                    >
                        <Icon name="plus" :size="14" />
                        {{ translate("toolkits.frontend.image_editor.drop") }}
                    </div>
                </div>

                <div v-if="image.isBuilding" class="flex items-center gap-2 text-small text-text-2" data-image-building>
                    <Icon name="refresh" :size="14" class="animate-spin" />
                    {{ translate("toolkits.frontend.image_editor.building") }}
                </div>
                <div v-if="image.failure" class="flex flex-col gap-2 rounded-card border border-line p-3" data-image-failed>
                    <p class="text-small font-semibold text-danger">
                        {{ translate("toolkits.frontend.image_editor.failed") }}
                    </p>
                    <pre class="overflow-x-auto text-small text-text">{{ image.failure }}</pre>
                    <p class="text-small text-text-3">{{ translate("toolkits.frontend.image_editor.keeps") }}</p>
                    <div v-if="image.retryHref">
                        <SecondaryButton size="small" :disabled="isSending" @click="send(image.retryHref)">
                            {{ translate("toolkits.frontend.image_editor.retry") }}
                        </SecondaryButton>
                    </div>
                </div>
                <div v-else-if="image.changes.length === 0 && image.canBuild">
                    <SecondaryButton size="small" :disabled="isSending" @click="send(image.buildHref)">
                        {{ translate("toolkits.frontend.image_editor.rebuild") }}
                    </SecondaryButton>
                </div>
            </section>

            <aside class="flex w-full flex-col gap-3 overflow-y-auto border-line px-4 py-5 @3xl:w-80 @3xl:border-l">
                <h3 class="text-small font-semibold text-text-2">
                    {{ translate("toolkits.frontend.image_editor.catalogue") }}
                </h3>
                <SearchField v-model="search" :label="translate('toolkits.frontend.image_editor.search')" />
                <div v-for="group in groups" :key="group.label" class="flex flex-col gap-1" data-catalogue-group>
                    <h4 class="px-2 text-badge text-text-3">{{ group.label }}</h4>
                    <CatalogueToolkit
                        v-for="toolkit in group.toolkits"
                        :key="toolkit.key"
                        :toolkit="toolkit"
                        @add="add"
                    />
                </div>
                <p v-if="groups.length === 0" class="px-2 text-small text-text-3">
                    {{ translate("toolkits.frontend.image_editor.no_match") }}
                </p>
                <CustomToolForm
                    v-if="isWriting"
                    :href="image.customToolHref"
                    :name="search.trim()"
                    @close="isWriting = false"
                />
                <SecondaryButton v-else size="small" data-new-tool @click="isWriting = true">
                    {{ translate("toolkits.frontend.image_editor.new_tool") }}
                </SecondaryButton>
            </aside>
        </div>
    </div>
</template>
