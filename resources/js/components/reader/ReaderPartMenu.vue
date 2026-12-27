<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Popover from "@components/menu/Popover.vue";
import { READER_BUTTON } from "@components/reader/readerFacts";
import { usePartAsked } from "@components/reader/readerPart";
import type { ReaderTextPartData } from "@/generated/types/core";

/**
 * What a domain adds to the text of a record, behind a button under its title in a narrow reader, with how many there
 * are. Asked for from the header, it opens ready to write.
 */

// ----------[ Setup ]----------

defineProps<{
    part: ReaderTextPartData;
}>();

const LIST_WIDTH = 360;

// ----------[ State ]----------

const isOpen = ref(false);
const isAsked = ref(false);
const place = useTemplateRef<HTMLElement>("place");

// ----------[ Lifecycle ]----------

usePartAsked(place, () => {
    isAsked.value = true;
    isOpen.value = true;
});
</script>

<template>
    <span ref="place">
        <Popover v-model:open="isOpen" :label="part.title" :width="LIST_WIDTH" sheet-on-phone @closed="isAsked = false">
            <template #trigger="{ open, toggle, panelId }">
                <BaseButton
                    :class="READER_BUTTON"
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    data-reader-part-button
                    @click="toggle"
                >
                    <Icon name="speech" :size="13" class="text-text-3" />
                    {{ part.title }}
                    <template v-if="part.count > 0">
                        <span class="text-text-3 tabular-nums">{{ part.count }}</span>
                    </template>
                    <Icon name="caret" :size="12" class="text-text-3" />
                </BaseButton>
            </template>
            <PageComponent :named="part.listComponent" :part="part" :starts-writing="isAsked" @done="isOpen = false" />
        </Popover>
    </span>
</template>
