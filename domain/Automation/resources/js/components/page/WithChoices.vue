<script setup lang="ts">
import PanelPage from "@components/panel/PanelPage.vue";
import type { ChatAutomationChoicesData } from "@generated/types/automation";
import { useAutomationChoices } from "../../composables/useAutomationChoices";

/**
 * What stands in it, once everything an automation of the chat can be made of is read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    place: string;
}>();

defineSlots<{
    default(props: { choices: ChatAutomationChoicesData }): unknown;
}>();

// ----------[ Composables ]----------

const { choices, hasFailed, read } = useAutomationChoices(() => props.place);
</script>

<template>
    <PanelPage :is-loading="choices === null" :has-failed="hasFailed" @try-again="read">
        <template v-if="choices">
            <slot :choices="choices" />
        </template>
    </PanelPage>
</template>
