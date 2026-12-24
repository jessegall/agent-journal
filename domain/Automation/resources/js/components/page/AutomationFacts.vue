<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { ChatAutomationData, Limit, ServiceState } from "@generated/types/automation";
import { fullDayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import { useNow } from "@shared/useNow";
import type { AutomationValues } from "../../composables/useAutomationChange";
import { SEND_MESSAGE } from "../chat/sentAction";
import AutomationFact from "./AutomationFact.vue";
import DoEditor from "./DoEditor.vue";
import FactChoice from "./FactChoice.vue";
import { FACT_VALUE } from "./factValue";
import WhenEditor from "./WhenEditor.vue";
import WithChoices from "./WithChoices.vue";

/**
 * How an automation stands, when it runs, what it does and how often at most, each changed where it stands by who may
 * change it.
 */

// ----------[ Types ]----------

type State = "on" | "off";

// ----------[ Setup ]----------

const props = defineProps<{
    automation: ChatAutomationData;
    place: string;
    canChange: boolean;
    errors: Record<string, string | undefined>;
    isSaving: boolean;
}>();

const emit = defineEmits<{
    change: [values: Partial<AutomationValues>, onSaved?: () => void];
}>();

const LIMITS: { value: Limit; label: string }[] = [
    { value: "none", label: translate("automation.frontend.limit.none") },
    { value: "hourly", label: translate("automation.frontend.limit.hourly") },
    { value: "daily", label: translate("automation.frontend.limit.daily") },
    { value: "once", label: translate("automation.frontend.limit.once") },
];

const STATES: { value: State; label: string }[] = [
    { value: "on", label: translate("automation.frontend.page.on") },
    { value: "off", label: translate("automation.frontend.page.paused") },
];

/** The states of an integration a run can start with. */
const WORKING: ReadonlySet<ServiceState> = new Set(["connected", "no_answer"]);

// ----------[ State ]----------

const opened = ref<"when" | "do" | null>(null);

// ----------[ Composables ]----------

const now = useNow();
const { choose } = useHostedActions();

// ----------[ Computed ]----------

const isSwitched = computed(() => props.canChange && props.automation.switch !== null);

const state = computed<State>({
    get: () => (props.automation.isOn ? "on" : "off"),
    set: (chosen) => {
        if (chosen !== state.value && props.automation.switch !== null) choose(props.automation.switch);
    },
});

const limit = computed<Limit>({
    get: () => props.automation.limit,
    set: (chosen) => {
        if (chosen !== props.automation.limit) emit("change", { limit: chosen });
    },
});

const doLine = computed(() => {
    const { actionKey, actionLabel, destination, recipient } = props.automation;
    const target = destination?.label ?? translate("automation.frontend.chat.this_chat");

    return [actionLabel, actionKey === SEND_MESSAGE ? target : recipient].filter((part) => part).join(" · ");
});

const integrations = computed(() =>
    props.automation.integrations.map(({ name, state: standing, stateLabel }, index) => ({
        name,
        lead: index === 0 ? "" : ", ",
        problem: WORKING.has(standing) ? null : ` · ${stateLabel}`,
    })),
);

// ----------[ Methods ]----------

function toggle(value: "when" | "do"): void {
    opened.value = opened.value === value ? null : value;
}

function save(values: Partial<AutomationValues>): void {
    emit("change", values, () => (opened.value = null));
}
</script>

<template>
    <dl class="m-0 mt-3.5" data-automation-facts>
        <AutomationFact :term="translate('automation.frontend.page.state')">
            <template v-if="isSwitched">
                <FactChoice
                    v-model="state"
                    :label="translate('automation.frontend.page.state')"
                    :options="STATES"
                    data-automation-state
                />
            </template>
            <template v-else>
                <span :class="{ 'text-tone-warn': automation.needsSomeone }">{{ automation.status }}</span>
            </template>
        </AutomationFact>
        <AutomationFact :term="translate('automation.frontend.chat.when')">
            <template v-if="canChange">
                <BaseButton
                    :class="FACT_VALUE"
                    :aria-expanded="opened === 'when'"
                    data-automation-when
                    @click="toggle('when')"
                >
                    {{ automation.when }}
                </BaseButton>
            </template>
            <template v-else>{{ automation.when }}</template>
            <template v-if="opened === 'when'" #fields>
                <WithChoices v-slot="{ choices }" :place="place">
                    <WhenEditor
                        :automation="automation"
                        :choices="choices"
                        :place="place"
                        :errors="errors"
                        :is-saving="isSaving"
                        @save="save"
                        @cancel="opened = null"
                    />
                </WithChoices>
            </template>
        </AutomationFact>
        <template v-if="automation.nextAt">
            <AutomationFact :term="translate('automation.frontend.repeat.next')">
                <time :datetime="automation.nextAt" class="tabular-nums" data-automation-next>
                    {{ fullDayTime(automation.nextAt, now) }}
                </time>
            </AutomationFact>
        </template>
        <template v-if="automation.source">
            <AutomationFact :term="translate('automation.frontend.chat.in')">
                {{ automation.source.label }}
            </AutomationFact>
        </template>
        <AutomationFact :term="translate('automation.frontend.chat.do')">
            <template v-if="canChange">
                <BaseButton
                    :class="FACT_VALUE"
                    :aria-expanded="opened === 'do'"
                    data-automation-do
                    @click="toggle('do')"
                >
                    {{ doLine }}
                </BaseButton>
            </template>
            <template v-else>{{ doLine }}</template>
            <template v-if="opened === 'do'" #fields>
                <WithChoices v-slot="{ choices }" :place="place">
                    <DoEditor
                        :automation="automation"
                        :choices="choices"
                        :errors="errors"
                        :is-saving="isSaving"
                        @save="save"
                        @cancel="opened = null"
                    />
                </WithChoices>
            </template>
        </AutomationFact>
        <template v-if="integrations.length > 0">
            <AutomationFact :term="translate('automation.frontend.page.integrations')" data-automation-integrations>
                <span>
                    <template v-for="{ name, lead, problem } in integrations" :key="name">
                        <span class="whitespace-pre">{{ lead }}</span>
                        {{ name }}
                        <template v-if="problem">
                            <span class="text-tone-warn">{{ problem }}</span>
                        </template>
                    </template>
                </span>
            </AutomationFact>
        </template>
        <AutomationFact :term="translate('automation.frontend.limit.label')">
            <template v-if="canChange">
                <FactChoice
                    v-model="limit"
                    :label="translate('automation.frontend.limit.label')"
                    :options="LIMITS"
                    data-automation-limit
                />
            </template>
            <template v-else>{{ LIMITS.find(({ value }) => value === automation.limit)?.label }}</template>
        </AutomationFact>
    </dl>
</template>
