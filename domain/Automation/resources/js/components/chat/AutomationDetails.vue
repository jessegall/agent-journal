<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ChatAutomationData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import CheckOutput from "../history/CheckOutput.vue";
import RunHistory from "../history/RunHistory.vue";
import AutomationDecision from "./AutomationDecision.vue";

/**
 * What an opened automation of a chat waits for and does, its runs, and the ways to change it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    canChange: boolean;
}>();

// ----------[ Computed ]----------

const isReviewedAbove = computed(() => props.automation.trigger.command !== null && props.automation.hasReview);

const missed = computed(() => {
    const { repeat } = props.automation.trigger;

    if (repeat === null || repeat.type === "once") return null;

    return repeat.missedTimes === "only-last"
        ? translate("automation.frontend.repeat.missed_times_only_last")
        : translate("automation.frontend.repeat.missed_times_every_one");
});
</script>

<template>
    <div class="grid gap-3 px-4 pt-1 pb-4 text-small" data-automation-details>
        <template v-if="automation.madeBy && !isReviewedAbove">
            <p class="m-0 text-text-2" data-automation-maker>
                {{ automation.madeBy }}
            </p>
        </template>
        <template v-if="automation.when && automation.trigger.type === 'time'">
            <p class="m-0 text-text-2">{{ automation.when }}</p>
        </template>
        <template v-if="missed">
            <p class="m-0 text-text-2">{{ translate("automation.frontend.repeat.missed_times") }} · {{ missed }}</p>
        </template>
        <template v-if="automation.check">
            <CheckOutput :output="automation.check.output" :reason="automation.check.reason" />
            <template v-if="automation.check.run">
                <PageActionButton
                    :action="automation.check.run"
                    size="touch"
                    class="justify-self-start"
                    data-run-check
                />
            </template>
        </template>
        <template v-if="automation.source">
            <p class="m-0 text-text-2">
                {{ translate("automation.frontend.chat.in") }} · {{ automation.source.label }}
            </p>
        </template>
        <template v-if="automation.actionKey === 'chat.send_message'">
            <p class="m-0 text-text-2">
                {{ translate("automation.frontend.chat.to") }} ·
                {{ automation.destination?.label ?? translate("automation.frontend.chat.this_chat") }}
            </p>
        </template>
        <template v-if="automation.recipient">
            <p class="m-0 text-text-2">{{ translate("automation.frontend.chat.to") }} · {{ automation.recipient }}</p>
        </template>
        <template v-if="automation.text">
            <p class="m-0 wrap-anywhere whitespace-pre-line text-text-2" v-text="automation.text" />
        </template>
        <template v-if="Object.keys(automation.actionDetails).length">
            <dl class="grid gap-1">
                <template v-for="(value, label) in automation.actionDetails" :key="label">
                    <div>
                        <dt class="font-medium">{{ label }}</dt>
                        <dd class="m-0 wrap-anywhere whitespace-pre-line text-text-2" v-text="value" />
                    </div>
                </template>
            </dl>
        </template>
        <template v-if="!isReviewedAbove">
            <AutomationDecision :automation="automation" />
        </template>
        <template v-if="!automation.restricted">
            <RunHistory :automation-id="automation.id" :stamp="`${automation.version}:${automation.historyVersion}`" />
        </template>
        <template v-if="canChange">
            <div class="flex gap-2">
                <SecondaryButton size="touch" :href="automation.href" data-automation-edit>
                    {{ translate("core.frontend.words.edit") }}
                </SecondaryButton>
                <PageActionButton :action="automation.delete" size="touch" is-outlined data-automation-delete />
            </div>
        </template>
    </div>
</template>
