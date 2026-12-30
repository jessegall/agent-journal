<script setup lang="ts">
import { computed, onMounted, watch } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import type { AutomationDraftData, ChatAutomationChoicesData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { ActionChange, IntegrationsChange, TriggerChange } from "../../composables/draftFields";
import type { useDraftChanges } from "../../composables/useDraftChanges";
import { useOthersChanges } from "../../composables/useOthersChanges";
import { viewerZone } from "../../timeZones";
import ApprovalSection from "../fields/ApprovalSection.vue";
import DoFields from "../fields/DoFields.vue";
import FieldSection from "../fields/FieldSection.vue";
import IntegrationsSection from "../fields/IntegrationsSection.vue";
import LimitFields from "../fields/LimitFields.vue";
import WhenFields from "../fields/WhenFields.vue";
import ChangedMark from "./ChangedMark.vue";
import WritingMark from "./WritingMark.vue";

/**
 * Every value of a draft, changed where it stands and saved by itself. What somebody else changed last is marked, with a
 * way back. A time an agent left without its zone gets the zone that shows, which is that of the viewer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
    choices: ChatAutomationChoicesData;
    changes: ReturnType<typeof useDraftChanges>;
}>();

// ----------[ Composables ]----------

const { fields, refusals, change, type } = props.changes;
const { changed, undo } = useOthersChanges(() => props.draft, props.changes);

// ----------[ Computed ]----------

const action = computed(() => fields.value.action);

const integrations = computed(() =>
    props.draft.integrations.filter(({ key }) => fields.value.integrations?.[key] !== undefined),
);

const writing = computed(() => {
    if (!props.draft.isWriting) return null;

    return props.draft.left.some((field) => field.startsWith("trigger")) ? "trigger" : "action";
});

const lacksZone = computed(() => {
    const { type: when, localTime, timezone } = fields.value.trigger ?? {};

    return when === "time" && Boolean(localTime) && !timezone && !props.draft.isWriting;
});

// ----------[ Watchers ]----------

watch(lacksZone, fillZone);

// ----------[ Lifecycle ]----------

onMounted(fillZone);

// ----------[ Methods ]----------

function fillZone(): void {
    if (lacksZone.value) change({ trigger: { timezone: viewerZone() } });
}

function changeTrigger(trigger: TriggerChange): void {
    change({ trigger });
}

function typeTrigger(trigger: TriggerChange): void {
    type({ trigger });
}

function changeAction(action: ActionChange): void {
    change({ action });
}

function typeAction(action: ActionChange): void {
    type({ action });
}

function changeIntegrations(chosen: IntegrationsChange): void {
    change({ integrations: chosen });
}
</script>

<template>
    <div data-draft-fields>
        <FieldSection
            :title="translate('automation.frontend.chat.when')"
            :is-marked="changed === 'trigger' || writing === 'trigger'"
        >
            <template #side>
                <template v-if="changed === 'trigger'">
                    <ChangedMark :mark="draft.editorMark" @undo="undo" />
                </template>
                <template v-else-if="writing === 'trigger'"><WritingMark /></template>
            </template>
            <WhenFields
                :trigger="fields.trigger ?? {}"
                :choices="choices"
                :place="draft.place"
                @change="changeTrigger"
                @type="typeTrigger"
            />
        </FieldSection>
        <FieldSection
            :title="translate('automation.frontend.chat.do')"
            :is-marked="changed === 'action' || writing === 'action'"
        >
            <template #side>
                <template v-if="changed === 'action'">
                    <ChangedMark :mark="draft.editorMark" @undo="undo" />
                </template>
                <template v-else-if="writing === 'action'"><WritingMark /></template>
            </template>
            <DoFields
                :action-key="action?.key ?? ''"
                :input="action?.input ?? {}"
                :recipient="draft.recipient"
                :is-writing="writing === 'action'"
                :choices="choices"
                @change="changeAction"
                @type="typeAction"
            />
        </FieldSection>
        <IntegrationsSection
            :integrations="integrations"
            :is-writing="writing !== null"
            :choices="choices"
            :is-marked="changed === 'integrations'"
            @change="changeIntegrations"
        >
            <template #side>
                <template v-if="changed === 'integrations'">
                    <ChangedMark :mark="draft.editorMark" @undo="undo" />
                </template>
            </template>
        </IntegrationsSection>
        <FieldSection :title="translate('automation.frontend.draft.limits')" :is-marked="changed === 'limit'">
            <template #side>
                <template v-if="changed === 'limit'">
                    <ChangedMark :mark="draft.editorMark" @undo="undo" />
                </template>
            </template>
            <LimitFields :fields="fields" @change="change" />
        </FieldSection>
        <template v-if="draft.approvals.length > 0">
            <ApprovalSection :approvals="draft.approvals" />
        </template>
        <template v-if="refusals.form">
            <FieldNote tone="error" role="alert" class="mt-3">{{ refusals.form }}</FieldNote>
        </template>
    </div>
</template>
