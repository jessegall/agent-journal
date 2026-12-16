<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import { useImageStack, useLastImage } from "../../composables/useImageStack";
import type { ImageBlockData, ImageChoiceData } from "@/generated/types/toolkits";

/**
 * Puts the open toolkit on an image, not saved yet, and opens that image: the one a person came from, or else one they
 * choose. Nothing shows when the image they came from has it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: ImageBlockData;
    images: readonly ImageChoiceData[];
}>();

// ----------[ Composables ]----------

const stack = useImageStack();
const { lastId, holds } = useLastImage();

// ----------[ Computed ]----------

const lastImage = computed(() => props.images.find((image) => image.profileId === lastId.value));
const canAddToLast = computed(() => lastImage.value !== undefined && !hasToolkit(lastImage.value));

// ----------[ Methods ]----------

function hasToolkit(image: ImageChoiceData): boolean {
    return holds(image.profileId, props.block.key) ?? image.hasToolkit;
}

function add(image: ImageChoiceData): void {
    stack.addOnOpen(image.profileId, props.block);
    router.visit(image.href);
}
</script>

<template>
    <template v-if="lastImage">
        <template v-if="canAddToLast">
            <PrimaryButton size="small" data-add-to-last @click="add(lastImage)">
                {{ translate("toolkits.frontend.placement.add_to", { name: lastImage.name }) }}
            </PrimaryButton>
        </template>
    </template>
    <template v-else>
        <Menu
            :label="translate('toolkits.frontend.placement.add')"
            :width="220"
            trigger-class="h-7 items-center gap-1.5 rounded-button border border-brand bg-brand px-2.5 text-small font-medium text-on-brand hover:brightness-112 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            data-add-to-image
        >
            <template #trigger>
                {{ translate("toolkits.frontend.placement.add") }}
                <Icon name="caret" :size="12" />
            </template>
            <template v-for="image in images" :key="image.profileId">
                <MenuItem :disabled="hasToolkit(image)" :data-add-to="image.profileId" @click="add(image)">
                    {{ image.name }}
                    <template v-if="hasToolkit(image)" #trailing>
                        {{ translate("toolkits.frontend.placement.has") }}
                    </template>
                </MenuItem>
            </template>
        </Menu>
    </template>
</template>
