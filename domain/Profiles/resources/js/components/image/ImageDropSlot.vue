<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { draggedOn } from "../../../../../Toolkits/resources/js/exports/toolkitDrag";
import { translate } from "@shared/translate";

/**
 * The place for a new toolkit on top of an image: tall with its icon while the image holds none or a toolkit is dragged
 * on, one line once it holds some, and an Add toolkits button where no toolkits stand beside the image.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isEmpty: boolean;
}>();

const emit = defineEmits<{
    add: [];
}>();

// ----------[ Computed ]----------

const added = computed(draggedOn);
const isLarge = computed(() => props.isEmpty || added.value !== null);

const title = computed(() => {
    if (added.value) return translate("toolkits.frontend.image.drop", { name: added.value.name });

    return translate("toolkits.frontend.image.empty");
});

const line = computed(() => {
    if (added.value) return translate("toolkits.frontend.image.drop_line");

    return translate("toolkits.frontend.image.empty_line");
});
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-1.5 rounded-field border-[1.5px] border-dashed px-4 py-2.5 text-center text-field"
        :class="[
            isLarge ? 'min-h-24 @2xl:min-h-47' : 'min-h-11',
            added ? 'border-tone-work bg-tone-work/6 text-tone-work' : 'border-border-3 text-text-3',
        ]"
        data-image-slot
    >
        <template v-if="isLarge">
            <span
                class="grid size-10 place-items-center rounded-card @max-2xl:hidden"
                :class="added ? 'bg-tone-work/12' : 'bg-chip'"
            >
                <Icon name="toolbox" :size="18" />
            </span>
            <p class="text-[13.5px] font-medium text-text @max-2xl:hidden">{{ title }}</p>
            <p class="@max-2xl:hidden">{{ line }}</p>
        </template>
        <template v-else>
            <p class="inline-flex items-center gap-1.5 @max-2xl:hidden">
                <Icon name="plus" :size="13" />
                {{ translate("toolkits.frontend.image.slot") }}
            </p>
        </template>
        <SecondaryButton class="@2xl:hidden" data-add-toolkit @click="emit('add')">
            {{ translate("toolkits.frontend.image.add_toolkit") }}
        </SecondaryButton>
    </div>
</template>
