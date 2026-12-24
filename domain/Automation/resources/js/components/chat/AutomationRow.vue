<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ChatAutomationData } from "@generated/types/automation";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import { useNow } from "@shared/useNow";
import AutomationDecision from "./AutomationDecision.vue";
import AutomationDetails from "./AutomationDetails.vue";
import CheckReview from "./CheckReview.vue";

/**
 * An automation in the panel of its chat: its name, how it stands and its switch, with the rest below it while it is open.
 */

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

const standing = computed(() => {
    const { nextAt, status, isOn, trigger, check } = props.automation;

    if (check !== null) return [isOn ? null : status, check.label, check.at && dayTime(check.at, now.value)];
    if (isOn && trigger.line !== null) return [trigger.line];

    return [nextAt === null ? status : dayTime(nextAt, now.value), trigger.line];
});

const line = computed(() => {
    const { status, actionLabel, limit, restricted } = props.automation;

    if (restricted) return status;

    const limitLabel = limit === "none" ? null : translate(`automation.frontend.limit.${limit}`);

    return [...standing.value, actionLabel, limitLabel].filter(Boolean).join(" · ");
});

const needsAttention = computed(() => {
    const { needsSomeone, check } = props.automation;

    return needsSomeone || check?.status === "failing" || check?.status === "could_not_run";
});

// ----------[ Methods ]----------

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
                <CheckReview :trigger="automation.trigger" :interval="automation.trigger.interval" />
                <template v-if="automation.hasReview && automation.madeBy">
                    <p class="m-0 text-text-2" data-automation-maker>
                        {{ automation.madeBy }}
                    </p>
                </template>
                <AutomationDecision :automation="automation" />
            </div>
        </template>
        <template v-if="isOpen">
            <AutomationDetails :automation="automation" :can-change="canChange" />
        </template>
    </li>
</template>
