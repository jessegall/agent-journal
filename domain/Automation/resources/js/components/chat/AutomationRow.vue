<script setup lang="ts">
import CheckReview from "./CheckReview.vue";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ChatAutomationData } from "@generated/types/automation";
import CheckOutput from "../history/CheckOutput.vue";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import { useNow } from "@shared/useNow";
import RunHistory from "../history/RunHistory.vue";

/**
 * The automation's trigger, switch, actions and history in its card or reader.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    canChange: boolean;
    isOpen: boolean;
    inReader?: boolean;
}>();

const emit = defineEmits<{
    toggle: [];
    edit: [];
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
const now = useNow();

// ----------[ Computed ]----------

const line = computed(() => {
    const { nextAt, status, isOn, trigger, actionLabel, limit, restricted, check } = props.automation;
    if (restricted) return status;

    const state = nextAt === null ? status : dayTime(nextAt, now.value);
    const shownState = isOn && trigger.line !== null ? null : state;

    const limitLabel = limit === "none" ? null : translate(`automation.frontend.limit.${limit}`);
    const checkTime = check?.at ? dayTime(check.at, now.value) : null;

    const parts = check ? [isOn ? null : status, check.label, checkTime] : [shownState, trigger.line];

    return [...parts, actionLabel, limitLabel].filter((part) => part !== null).join(" · ");
});

const schedule = computed(() => {
    const { trigger } = props.automation;
    if (trigger.type === "check") {
        return trigger.everyMinutes === 0
            ? translate("automation.frontend.check.hand")
            : translate("automation.frontend.check.interval", { minutes: trigger.everyMinutes });
    }

    if (trigger.localTime === null || trigger.repeat === null) return null;

    const { repeat } = trigger;
    const interval = frequency(repeat);
    const missed =
        repeat.type !== "once"
            ? translate(
                  repeat.missedTimes === "only-last"
                      ? "automation.frontend.repeat.missed_times_only_last"
                      : "automation.frontend.repeat.missed_times_every_one",
              )
            : null;
    const end = repeat.until === null ? null : `${translate("automation.frontend.repeat.until")} ${repeat.until}`;

    return [trigger.localTime.replace("T", " "), trigger.timezone, interval, end, missed]
        .filter((part) => part !== null)
        .join(" · ");
});

// ----------[ Methods ]----------

function frequency(repeat: NonNullable<ChatAutomationData["trigger"]["repeat"]>): string {
    if (repeat.type === "hours") {
        return translate("automation.frontend.chat.interval", { hours: repeat.hours });
    }

    if (repeat.type === "chosen_days") {
        const format = new Intl.DateTimeFormat(undefined, { weekday: "short", timeZone: "UTC" });

        return repeat.days.map((day) => format.format(Date.UTC(2024, 0, day))).join(", ");
    }

    return translate(`automation.frontend.repeat.type.${repeat.type}`);
}

function flip(): void {
    if (props.automation.switch === null) return emit("edit");

    choose(props.automation.switch);
}
</script>

<template>
    <li :data-automation="automation.id">
        <div
            class="flex min-h-12 items-center gap-3 px-4 pointer-coarse:min-h-14"
            :class="{ 'hover:bg-hover': !inReader }"
        >
            <span v-if="inReader" class="min-w-0 flex-1 wrap-anywhere text-small text-text-2">
                {{ line }}
            </span>
            <BaseButton
                v-else
                class="min-w-0 flex-1 py-2 text-left outline-none focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                @click="emit('toggle')"
            >
                <span class="block truncate text-field font-medium text-text">{{ automation.title }}</span>
                <span
                    class="block truncate text-meta"
                    :class="
                        automation.needsSomeone || ['failing', 'could_not_run'].includes(automation.check?.status ?? '')
                            ? 'text-tone-warn'
                            : 'text-text-3'
                    "
                    data-automation-line
                >
                    {{ line }}
                </span>
            </BaseButton>
            <template v-if="canChange && !automation.hasReview && !automation.restricted">
                <Toggle
                    :model-value="automation.isOn"
                    :label="automation.switch?.label ?? translate('automation.frontend.chat.turn_on_again')"
                    data-automation-switch
                    @update:model-value="flip"
                />
            </template>
        </div>
        <div v-if="automation.trigger.command && (isOpen || automation.hasReview)" class="grid min-w-0 gap-2 px-4 pb-3">
            <CheckReview :trigger="automation.trigger" :interval="schedule" />
            <p v-if="automation.hasReview && automation.madeBy" class="m-0 text-text-2" data-automation-maker>
                {{ automation.madeBy }}
            </p>
            <div v-if="automation.approve || automation.decline" class="flex flex-wrap gap-2">
                <PageActionButton v-if="automation.decline" :action="automation.decline" data-automation-decline />
                <PageActionButton v-if="automation.approve" :action="automation.approve" data-automation-approve />
            </div>
        </div>
        <template v-if="isOpen">
            <div class="grid gap-3 px-4 pt-1 pb-4 text-small" data-automation-details>
                <p
                    v-if="automation.madeBy && !inReader && !(automation.trigger.command && automation.hasReview)"
                    class="m-0 text-text-2"
                    data-automation-maker
                >
                    {{ automation.madeBy }}
                </p>
                <p v-if="schedule && !automation.trigger.command" class="m-0 text-text-2">{{ schedule }}</p>
                <template v-if="automation.check">
                    <CheckOutput :output="automation.check.output" :reason="automation.check.reason" />
                    <PageActionButton
                        v-if="automation.check.run"
                        :action="automation.check.run"
                        size="touch"
                        class="justify-self-start"
                        data-run-check
                    />
                </template>
                <p v-if="automation.source" class="m-0 text-text-2">
                    {{ translate("automation.frontend.chat.in") }} · {{ automation.source.label }}
                </p>
                <p v-if="automation.actionKey === 'chat.send_message'" class="m-0 text-text-2">
                    {{ translate("automation.frontend.chat.to") }} ·
                    {{ automation.destination?.label ?? translate("automation.frontend.chat.this_chat") }}
                </p>
                <p v-if="automation.recipient" class="m-0 text-text-2">
                    {{ translate("automation.frontend.chat.to") }} · {{ automation.recipient }}
                </p>
                <template v-if="automation.text">
                    <p class="m-0 wrap-anywhere whitespace-pre-line text-text-2" v-text="automation.text" />
                </template>
                <dl v-if="Object.keys(automation.actionDetails).length" class="grid gap-1">
                    <div v-for="(value, label) in automation.actionDetails" :key="label">
                        <dt class="font-medium">{{ label }}</dt>
                        <dd class="m-0 wrap-anywhere whitespace-pre-line text-text-2">{{ value }}</dd>
                    </div>
                </dl>
                <div
                    v-if="!automation.trigger.command && (automation.approve || automation.decline)"
                    class="flex gap-2"
                >
                    <PageActionButton v-if="automation.approve" :action="automation.approve" data-automation-approve />
                    <PageActionButton v-if="automation.decline" :action="automation.decline" data-automation-decline />
                </div>
                <template v-if="!automation.restricted">
                    <h2 v-if="inReader" class="m-0 pt-3 font-medium text-text">
                        {{ translate("automation.frontend.history.label") }}
                    </h2>
                    <RunHistory
                        :automation-id="automation.id"
                        :stamp="`${automation.version}:${automation.historyVersion}`"
                    />
                </template>
                <template v-if="canChange && !inReader">
                    <div class="flex gap-2">
                        <SecondaryButton size="touch" data-automation-edit @click="emit('edit')">
                            {{ translate("core.frontend.words.edit") }}
                        </SecondaryButton>
                        <PageActionButton :action="automation.delete" size="touch" is-outlined data-automation-delete />
                    </div>
                </template>
            </div>
        </template>
    </li>
</template>
