<script setup lang="ts">
import { computed } from "vue";
import LinkedText from "@components/text/LinkedText.vue";
import type { ChatAutomationData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { SEND_MESSAGE } from "../chat/sentAction";
import PageSection from "./PageSection.vue";
import WrittenValue from "./WrittenValue.vue";

/**
 * The words an automation sends or works with, changed where they stand by who may change it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    shownText: string | null;
    canChange: boolean;
}>();

const emit = defineEmits<{
    change: [values: Partial<AutomationValues>];
}>();

// ----------[ Computed ]----------

const textTitle = computed(() =>
    props.automation.actionKey === SEND_MESSAGE
        ? translate("automation.frontend.chat.text")
        : translate("automation.frontend.page.text"),
);

// ----------[ Methods ]----------

function changeText(text: string): void {
    const { actionKey, actionInput } = props.automation;

    emit("change", { action: { key: actionKey, input: { ...actionInput, text } } });
}
</script>

<template>
    <PageSection :title="textTitle">
        <template v-if="canChange">
            <WrittenValue
                :key="automation.id"
                :value="automation.text ?? ''"
                :shown-text="shownText"
                :label="textTitle"
                :is-required="automation.actionKey === SEND_MESSAGE"
                class="max-w-160 rounded-xl border border-border bg-raised px-3.5 py-3 text-body leading-6 text-text hover:border-border-3 focus:border-text-4"
                data-automation-text
                @change="changeText"
            />
        </template>
        <template v-else>
            <p
                class="m-0 max-w-160 rounded-xl border border-border bg-raised px-3.5 py-3 text-body leading-6 wrap-anywhere whitespace-pre-line text-text"
            >
                <LinkedText :text="shownText ?? ''" />
            </p>
        </template>
    </PageSection>
</template>
