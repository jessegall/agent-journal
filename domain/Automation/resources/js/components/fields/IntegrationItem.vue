<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { AutomationIntegrationData, ChangePermission } from "@generated/types/automation";
import { translate } from "@shared/translate";
import FieldRecord from "./FieldRecord.vue";
import LineChoice from "./LineChoice.vue";

/**
 * One integration of an automation: how far it is, and at the end of the line what helps it further or how its changes
 * are allowed. One that is gone or not connected can be taken away there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    integration: AutomationIntegrationData;
}>();

const emit = defineEmits<{
    allow: [changes: ChangePermission];
    remove: [];
}>();

const PERMISSIONS: { value: ChangePermission; label: string }[] = [
    { value: "ask", label: translate("automation.frontend.draft.changes.ask") },
    { value: "allow", label: translate("automation.frontend.draft.changes.allow") },
];

// ----------[ Computed ]----------

const isConnected = computed(() => props.integration.state === "connected");

const line = computed(() => {
    if (!isConnected.value) return props.integration.stateLabel;

    const reads = props.integration.hasChanges
        ? translate("automation.frontend.draft.reads_at_once")
        : translate("automation.frontend.draft.only_reads");

    return `${props.integration.stateLabel} · ${reads}`;
});

const tone = computed(() => {
    if (["sign_in_needed", "not_connected"].includes(props.integration.state)) return "warn";

    return ["no_answer", "gone"].includes(props.integration.state) ? "danger" : undefined;
});

const control = computed(() => {
    if (props.integration.state === "signing_in") return "busy";
    if (props.integration.action) return "help";
    if (!isConnected.value || !props.integration.hasChanges) return "nothing";

    return props.integration.canManage ? "choice" : "permission";
});

const isRemovable = computed(() => ["gone", "not_connected"].includes(props.integration.state));
const permissionLabel = computed(() => PERMISSIONS.find(({ value }) => value === props.integration.changes)?.label);

const permission = computed({
    get: () => props.integration.changes,
    set: (changes: ChangePermission) => emit("allow", changes),
});
</script>

<template>
    <FieldRecord
        :icon="integration.icon"
        :image="integration.image"
        :title="integration.name"
        :line="line"
        :line-tone="tone"
        :data-field="`integrations.${integration.key}`"
        :data-integration-state="integration.state"
    >
        <SwitchCase :value="control">
            <template #busy><Spinner size="sm" /></template>
            <template #help>
                <template v-if="integration.action">
                    <PageActionButton :action="integration.action" size="touch" />
                </template>
            </template>
            <template #choice>
                <LineChoice
                    v-model="permission"
                    :options="PERMISSIONS"
                    :joint="translate('automation.frontend.draft.changes')"
                    :label="translate('automation.frontend.draft.changes')"
                    is-bare
                    class="-mr-1.5"
                />
            </template>
            <template #permission>
                <span class="text-small text-text-3">{{ permissionLabel }}</span>
            </template>
        </SwitchCase>
        <template v-if="isRemovable">
            <IconButton
                :label="translate('automation.frontend.draft.remove_integration')"
                icon="close"
                data-remove-integration
                @click="emit('remove')"
            />
        </template>
    </FieldRecord>
</template>
