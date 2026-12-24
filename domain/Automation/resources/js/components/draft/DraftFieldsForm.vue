<script setup lang="ts">
import { computed } from "vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import type { AutomationDraftData, RepeatData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useAutomationChoices } from "../../composables/useAutomationChoices";
import type { DraftTrigger } from "../../composables/draftFields";
import type { useDraftChanges } from "../../composables/useDraftChanges";
import { viewerZone } from "../../timeZones";
import { ONCE } from "../chat/automationDraft";
import CheckFields from "../chat/CheckFields.vue";
import TriggerFields from "../chat/TriggerFields.vue";
import { triggerValues, type TriggerValues } from "../chat/triggerValues";
import ActionFields from "../form/ActionFields.vue";
import LimitField from "../form/LimitField.vue";
import RepeatFields from "../form/RepeatFields.vue";

/**
 * The fields of a draft, each saved by itself once it changes, and none of them needed to save the others.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
    changes: ReturnType<typeof useDraftChanges>;
}>();

const { fields, refusals, change, type } = props.changes;

// ----------[ Composables ]----------

const { choices, hasFailed, read } = useAutomationChoices(() => props.draft.place);

// ----------[ Computed ]----------

const trigger = computed<TriggerValues>({
    get: () => {
        const { key, repeat: _repeat, ...known } = fields.value.trigger ?? {};

        return { ...triggerValues(), ...known, eventKey: key ?? "" };
    },
    set: (values) => type({ trigger: changedTrigger(values) }),
});

const repeat = computed<RepeatData>({
    get: () => ({ ...ONCE, ...fields.value.trigger?.repeat }),
    set: (values) => change({ trigger: { repeat: values } }),
});

const limit = computed({
    get: () => fields.value.limit ?? "none",
    set: (chosen) => change({ limit: chosen }),
});

const actionKey = computed({
    get: () => fields.value.action?.key ?? "",
    set: (chosen) => change({ action: { key: chosen } }),
});

const input = computed<Record<string, string>>({
    get: () => fields.value.action?.input ?? {},
    set: (values) => type({ action: { input: changedInput(values) } }),
});

const title = computed({
    get: () => fields.value.title ?? "",
    set: (words) => type({ title: words === "" ? null : words }),
});

// ----------[ Methods ]----------

function changedTrigger(values: TriggerValues): { [Name in keyof DraftTrigger]?: DraftTrigger[Name] | null } {
    const before = trigger.value;
    const names = Object.keys(values) as (keyof TriggerValues)[];
    const changed = names.filter((name) => values[name] !== before[name] || name === "type");
    const entries = changed.map((name) => [name === "eventKey" ? "key" : name, given(values[name])]);

    return { ...Object.fromEntries(entries), ...(values.type === "time" ? { timezone: zone(values) } : {}) };
}

function changedInput(values: Record<string, string>): Record<string, string | null> {
    const changed = Object.entries(values).filter(([name, value]) => value !== (input.value[name] ?? ""));

    return Object.fromEntries(changed.map(([name, value]) => [name, value === "" ? null : value]));
}

function given(value: string | number | null): string | number | null {
    return value === "" ? null : value;
}

function zone({ timezone }: TriggerValues): string {
    return timezone || viewerZone();
}
</script>

<template>
    <PanelPage :is-loading="choices === null" :has-failed="hasFailed" @try-again="read">
        <div v-if="choices" class="flex flex-col gap-4 p-4" data-draft-fields>
            <TriggerFields
                v-model="trigger"
                :speakers="choices.speakers"
                :events="choices.events"
                :sources="choices.sources"
                :can-check="choices.checkTargets.length > 0 || trigger.type === 'check'"
                :errors="refusals"
            />
            <CheckFields
                v-if="trigger.type === 'check'"
                v-model="trigger"
                :targets="choices.checkTargets"
                :place="draft.place"
                :errors="refusals"
            />
            <RepeatFields
                v-if="trigger.type === 'time'"
                v-model="repeat"
                :local-time="trigger.localTime"
                :timezone="trigger.timezone"
            />
            <LimitField v-model="limit" />
            <ActionFields
                v-model:action-key="actionKey"
                v-model:input="input"
                :choices="choices"
                :errors="refusals"
            />
            <Field
                v-model="title"
                :label="translate('automation.frontend.chat.name')"
                :placeholder="draft.name"
                :maxlength="120"
                data-automation-name
            />
            <FieldNote v-if="refusals.form" tone="error" role="alert">{{ refusals.form }}</FieldNote>
        </div>
    </PanelPage>
</template>
