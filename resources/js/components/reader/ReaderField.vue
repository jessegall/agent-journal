<script setup lang="ts">
import { computed } from "vue";
import TextLink from "@components/text/TextLink.vue";
import CopyableText from "@components/display/CopyableText.vue";
import FactItem from "@components/list/FactItem.vue";
import ReaderFieldChange from "@components/reader/ReaderFieldChange.vue";
import { dateTime } from "@shared/format";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * One labelled value of a record, with Copy beside a value to use elsewhere, a link to the page it names, a time in the
 * viewer's own and a field for one that is changed here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: ReaderFieldData;
}>();

// ----------[ Computed ]----------

const shown = computed(() => (props.field.isTime ? dateTime(props.field.value) : props.field.value));
</script>

<template>
    <FactItem :term="field.label">
        <template v-if="field.isCopyable"><CopyableText :text="field.value" /></template>
        <template v-else-if="field.change">
            <ReaderFieldChange :label="field.label" :value="field.value" :change="field.change" />
        </template>
        <template v-else-if="field.href">
            <TextLink :href="field.href">{{ shown }}</TextLink>
        </template>
        <template v-else>{{ shown }}</template>
    </FactItem>
</template>
