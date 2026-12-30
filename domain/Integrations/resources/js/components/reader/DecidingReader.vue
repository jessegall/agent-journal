<script setup lang="ts">
import RecordReader from "@components/reader/RecordReader.vue";
import type { IntegrationChangePage } from "@generated/types/integrations";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A record that waits for a decision beside the integrations: the record reader, with the decision in the main column.
 */

// ----------[ Setup ]----------

const props = defineProps<RecordParts & Pick<IntegrationChangePage, "reader">>();

defineOptions({
    inheritAttrs: false,
});

defineSlots<{ default: () => unknown }>();
</script>

<template>
    <RecordReader :reader="reader" v-bind="partsOf(props)">
        <template #main>
            <div class="px-6 pt-5 pb-7">
                <slot />
            </div>
        </template>
    </RecordReader>
</template>
