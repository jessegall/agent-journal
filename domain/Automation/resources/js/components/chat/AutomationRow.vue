<script setup lang="ts">
import { router } from "@inertiajs/vue3";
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
 * The automation's trigger, switch, actions and history in the panel of its chat.
 */

// ----------[ Types ]----------

type Repeat = NonNullable<ChatAutomationData["trigger"]["repeat"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    canChange: boolean;
    isOpen: boolean;
}>();

const emit = defineEmits<{
    toggle: [];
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

    const checkParts = [isOn ? null : status, check?.label ?? null, checkTime];
    const parts = check ? checkParts : [shownState, trigger.line];

    return [...parts, actionLabel, limitLabel].filter((part) => part !== null).join(" · ");
});

const schedule = computed(() => {
    const { trigger } = props.automation;
    if (trigger.type === "check") return checkInterval(trigger.everyMinutes);

    if (trigger.localTime === null || trigger.repeat === null) return null;

    const { repeat } = trigger;
    const missed = repeat.type === "once" ? null : missedTimes(repeat);
    const end = repeat.until === null ? null : `${translate("automation.frontend.repeat.until")} ${repeat.until}`;

    return [trigger.localTime.replace("T", " "), trigger.timezone, frequency(repeat), end, missed]
        .filter((part) => part !== null)
        .join(" · ");
});

const needsAttention = computed(() => {
    const { needsSomeone, check } = props.automation;

    return needsSomeone || check?.status === "failing" || check?.status === "could_not_run";
});

// ----------[ Methods ]----------

function checkInterval(minutes: number): string {
    if (minutes === 0) return translate("automation.frontend.check.hand");

    return translate("automation.frontend.check.interval", { minutes });
}

function missedTimes(repeat: Repeat): string {
    if (repeat.missedTimes === "only-last") return translate("automation.frontend.repeat.missed_times_only_last");

    return translate("automation.frontend.repeat.missed_times_every_one");
}

function frequency(repeat: Repeat): string {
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
    if (props.automation.switch === null) router.visit(props.automation.href);
    else choose(props.automation.switch);
}
</script>

<template>
    <li :data-automation="automation.id">
        <div class="flex min-h-12 items-center gap-3 px-4 hover:bg-hover pointer-coarse:min-h-14">
            <BaseButton
                class="min-w-0 flex-1 py-2 text-left outline-none focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                @click="emit('toggle')"
            >
                <span class="block truncate text-field font-medium text-text">{{ automation.title }}</span>
                <span
                    class="block truncate text-meta"
                    :class="needsAttention ? 'text-tone-warn' : 'text-text-3'"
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
        <template v-if="automation.trigger.command && (isOpen || automation.hasReview)">
            <div class="grid min-w-0 gap-2 px-4 pb-3">
                <CheckReview :trigger="automation.trigger" :interval="schedule" />
                <template v-if="automation.hasReview && automation.madeBy">
                    <p class="m-0 text-text-2" data-automation-maker>
                        {{ automation.madeBy }}
                    </p>
                </template>
                <template v-if="automation.approve || automation.decline">
                    <div class="flex flex-wrap gap-2">
                        <template v-if="automation.decline">
                            <PageActionButton :action="automation.decline" data-automation-decline />
                        </template>
                        <template v-if="automation.approve">
                            <PageActionButton :action="automation.approve" data-automation-approve />
                        </template>
                    </div>
                </template>
            </div>
        </template>
        <template v-if="isOpen">
            <div class="grid gap-3 px-4 pt-1 pb-4 text-small" data-automation-details>
                <template v-if="automation.madeBy && !(automation.trigger.command && automation.hasReview)">
                    <p class="m-0 text-text-2" data-automation-maker>
                        {{ automation.madeBy }}
                    </p>
                </template>
                <template v-if="schedule && !automation.trigger.command">
                    <p class="m-0 text-text-2">{{ schedule }}</p>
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
                    <p class="m-0 text-text-2">
                        {{ translate("automation.frontend.chat.to") }} · {{ automation.recipient }}
                    </p>
                </template>
                <template v-if="automation.text">
                    <p class="m-0 wrap-anywhere whitespace-pre-line text-text-2" v-text="automation.text" />
                </template>
                <template v-if="Object.keys(automation.actionDetails).length">
                    <dl class="grid gap-1">
                        <template v-for="(value, label) in automation.actionDetails" :key="label">
                            <div>
                                <dt class="font-medium">{{ label }}</dt>
                                <dd class="m-0 wrap-anywhere whitespace-pre-line text-text-2">{{ value }}</dd>
                            </div>
                        </template>
                    </dl>
                </template>
                <template v-if="!automation.trigger.command && (automation.approve || automation.decline)">
                    <div class="flex gap-2">
                        <template v-if="automation.approve">
                            <PageActionButton :action="automation.approve" data-automation-approve />
                        </template>
                        <template v-if="automation.decline">
                            <PageActionButton :action="automation.decline" data-automation-decline />
                        </template>
                    </div>
                </template>
                <template v-if="!automation.restricted">
                    <RunHistory
                        :automation-id="automation.id"
                        :stamp="`${automation.version}:${automation.historyVersion}`"
                    />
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
    </li>
</template>
