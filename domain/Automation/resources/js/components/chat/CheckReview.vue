<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ChatAutomationTriggerData } from "@generated/types/automation";
import { commandLines } from "./commandLines";

/**
 * A check to read before it is approved: what it does in plain words, where it runs, how often and with which secrets. The
 * command itself stands folded below, set out in lines; without an explanation it is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: ChatAutomationTriggerData;
    interval: string | null;
}>();

// ----------[ State ]----------

const isCommandShown = ref(props.trigger.explanation === "");

// ----------[ Computed ]----------

const facts = computed(() => {
    const { targetName, runsAsAgent, secretNames } = props.trigger;

    return [
        {
            label: translate(runsAsAgent ? "automation.frontend.check.runs_as" : "automation.frontend.check.runs_in"),
            value: targetName,
        },
        { label: translate("automation.frontend.check.runs"), value: props.interval },
        { label: translate("automation.frontend.check.secrets"), value: secretNames.join(", ") },
    ].filter(({ value }) => value);
});
</script>

<template>
    <div class="grid min-w-0 gap-2.5 text-small" data-check-review>
        <p
            class="m-0 leading-relaxed wrap-anywhere whitespace-pre-line"
            :class="trigger.explanation ? 'text-text' : 'text-tone-warn'"
            data-check-explanation
        >
            {{ trigger.explanation || translate("automation.frontend.check.explained_by_nobody") }}
        </p>
        <dl class="m-0 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
            <template v-for="{ label, value } in facts" :key="label">
                <dt class="text-text-3">{{ label }}</dt>
                <dd class="m-0 min-w-0 wrap-anywhere text-text-2">{{ value }}</dd>
            </template>
        </dl>
        <BaseButton
            class="flex items-center gap-1.5 justify-self-start text-text-2 outline-none hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
            :aria-expanded="isCommandShown"
            data-check-command-toggle
            @click="isCommandShown = !isCommandShown"
        >
            <Icon name="chevron-down" :size="12" :class="{ '-rotate-90': !isCommandShown }" />
            {{ translate("automation.frontend.check.command") }}
        </BaseButton>
        <template v-if="isCommandShown">
            <CodeLines
                class="max-h-72 overflow-y-auto rounded-md p-3 text-meta"
                is-wrapped
                language="sh"
                :code="commandLines(trigger.shownCommand)"
                data-saved-check-command
            />
        </template>
        <p class="m-0 text-text-3" data-check-scripts>{{ translate("automation.frontend.check.scripts_change") }}</p>
    </div>
</template>
