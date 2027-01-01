<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import QuietField from "@components/form/QuietField.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { translate } from "@shared/translate";
import type { CustomToolData, ImageShowPage } from "@generated/types/toolkits";
import { useImageChange } from "../../composables/imageChanges";
import ProposedTool from "../proposal/ProposedTool.vue";
import ImageBuildState from "./ImageBuildState.vue";
import ImageCatalogue from "./ImageCatalogue.vue";
import ImageToolkits from "./ImageToolkits.vue";

/**
 * An image beside its list, edited where it stands under a record's header: its name, state and the profiles that use it,
 * its toolkits as blocks, and the catalogue beside them to drag or add from. A change saves at once and shows with Undo
 * and Build; nothing builds by itself. A failed build shows why, with Edit tool for a custom tool and Retry, while
 * profiles keep its last good build. Without room beside it, Add toolkit opens the catalogue in place of the image.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ImageShowPage, "image" | "imageCatalogue" | "imageLinks" | "imageProposals">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isCataloguing = ref(false);
const draft = ref<CustomToolData | null>(null);

// ----------[ Composables ]----------

const { isSending, error, send } = useImageChange();

// ----------[ Computed ]----------

const state = computed(() => props.image.state);
const changes = computed(() => props.image.changes);
const offered = computed(() => props.imageCatalogue.flatMap((group) => group.toolkits));
const keys = computed(() => props.image.toolkitKeys);
const toolkits = computed(() => keys.value.flatMap((key) => offered.value.filter((toolkit) => toolkit.key === key)));
const imageClass = computed(() => (isCataloguing.value ? "hidden @3xl:flex" : "flex"));
const catalogueClass = computed(() => (isCataloguing.value ? "flex" : "hidden @3xl:flex"));

// ----------[ Methods ]----------

function saveToolkits(toolkits: string[]): void {
    send(props.imageLinks.updateHref, { toolkits });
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
    send(props.imageLinks.updateHref, { name });
}

function editFailedTool(): void {
    if (props.image.failedTool === null) return;

    draft.value = { ...props.image.failedTool };
    isCataloguing.value = true;
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col @container" data-image-editor>
        <div :class="{ 'hidden @3xl:block': isCataloguing }">
            <RecordHeader
                :title="image.name"
                :meta="translate('toolkits.frontend.image_editor.type')"
                icon="layers"
                :context-menu="imageLinks.contextMenu"
                title-on-page="seen"
            />
        </div>
        <div class="flex min-h-0 flex-1 flex-col @3xl:flex-row">
            <section class="min-w-0 flex-1 flex-col gap-4 overflow-y-auto px-6 py-5" scroll-region :class="imageClass">
                <header class="flex flex-col gap-2">
                    <div class="-mx-2 flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <QuietField
                                :value="image.name"
                                :label="translate('toolkits.frontend.image_editor.name')"
                                @change="rename"
                            />
                        </div>
                        <StateBadge :label="state.label" :tone="state.tone" />
                    </div>
                    <p class="text-small text-text-3">{{ image.facts }}</p>
                    <p class="text-small text-text-2" data-image-used-by>
                        {{ translate("toolkits.frontend.image_editor.used_by") }}
                        <span class="text-text">
                            {{ image.usedBy.join(", ") || translate("toolkits.frontend.image_editor.no_profiles") }}
                        </span>
                    </p>
                </header>

                <template v-if="changes.length > 0">
                    <div class="flex items-center gap-3 rounded-card bg-bg-2 px-3 py-2" data-image-changes>
                        <span class="min-w-0 flex-1 truncate text-small text-text">
                            {{ changes.join("   ") }}
                        </span>
                        <GhostButton size="small" :disabled="isSending" data-image-undo @click="undo">
                            {{ translate("toolkits.frontend.image_editor.undo") }}
                        </GhostButton>
                        <PrimaryButton
                            size="small"
                            :disabled="!image.canBuild || isSending"
                            @click="send(imageLinks.buildHref)"
                        >
                            {{ translate("toolkits.frontend.image_editor.build") }}
                        </PrimaryButton>
                    </div>
                </template>
                <template v-if="error">
                    <p class="text-small text-danger" role="alert">{{ error }}</p>
                </template>

                <article
                    v-for="proposal in imageProposals.items"
                    :key="proposal.title"
                    class="rounded-card border border-border-3"
                    data-image-proposal-waiting
                >
                    <h2 class="px-3 pt-2.5 text-small font-semibold text-text">{{ proposal.title }}</h2>
                    <ProposedTool :proposal="proposal" />
                </article>
                <template v-if="imageProposals.moreHref">
                    <Link
                        :href="imageProposals.moreHref"
                        class="self-start text-small text-text-2"
                        preserve-scroll
                        preserve-state
                        data-more-proposals
                    >
                        {{ translate("toolkits.frontend.image_editor.more_proposals") }}
                    </Link>
                </template>

                <ImageToolkits :toolkits="toolkits" @add="add" @remove="remove" @catalogue="isCataloguing = true" />
                <ImageBuildState
                    :image="image"
                    :build-href="imageLinks.buildHref"
                    :is-sending="isSending"
                    @send="send"
                    @edit-tool="editFailedTool"
                />
            </section>

            <ImageCatalogue
                v-model:draft="draft"
                :class="catalogueClass"
                :image="image"
                :image-catalogue="imageCatalogue"
                :image-links="imageLinks"
                @add="add"
                @back="isCataloguing = false"
            />
        </div>
    </div>
</template>
