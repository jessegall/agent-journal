<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import { useListAsked } from "@components/reader/readerPart";
import type { ReaderTextPartData } from "@/generated/types/core";

/**
 * What a domain adds to the text of a record, as a section of the column beside it. Asked for from the header, it is
 * ready to write in.
 */

// ----------[ Setup ]----------

defineProps<{
    part: ReaderTextPartData;
}>();

// ----------[ State ]----------

const askedCount = ref(0);
const place = useTemplateRef<HTMLElement>("place");

// ----------[ Composables ]----------

useListAsked(place, () => {
    askedCount.value++;
    place.value?.scrollIntoView({ block: "nearest" });
});
</script>

<template>
    <div ref="place" data-reader-part-section>
        <TitledSection :title="part.title" :level="3" :count="part.count || undefined" compact is-inset>
            <div class="px-4">
                <PageComponent
                    :key="askedCount"
                    :named="part.listComponent"
                    :part="part"
                    :starts-writing="askedCount > 0"
                />
            </div>
        </TitledSection>
    </div>
</template>
