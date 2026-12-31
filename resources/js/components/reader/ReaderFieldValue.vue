<script setup lang="ts">
import { computed } from "vue";
import CopyableText from "@components/display/CopyableText.vue";
import ReaderFieldChange from "@components/reader/ReaderFieldChange.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import TextLink from "@components/text/TextLink.vue";
import { dateTime, dayTime } from "@shared/format";
import type { ReaderFieldData } from "@/generated/types/core";

/**
 * The value of one labelled fact: with Copy when it is used elsewhere, a link to the page it names, a time in the
 * viewer's own, and a field for one that is changed here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: ReaderFieldData;
}>();

// ----------[ Computed ]----------

const shown = computed(() => {
    if (props.field.isDayTime) return dayTime(props.field.value, new Date());

    return props.field.isTime ? dateTime(props.field.value) : props.field.value;
});

const look = computed(() => {
    if (props.field.isCopyable) return "copyable";
    if (props.field.change) return "changeable";

    return props.field.href ? "linked" : "plain";
});
</script>

<template>
    <SwitchCase :value="look">
        <template #copyable><CopyableText :text="field.value" /></template>
        <template v-if="field.change" #changeable>
            <ReaderFieldChange :label="field.label" :value="field.value" :change="field.change" />
        </template>
        <template v-if="field.href" #linked>
            <TextLink :href="field.href">{{ shown }}</TextLink>
        </template>
        <template #default>{{ shown }}</template>
    </SwitchCase>
</template>
