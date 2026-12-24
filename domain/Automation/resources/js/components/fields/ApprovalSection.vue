<script setup lang="ts">
import type { AutomationApprovalData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import FieldRecord from "./FieldRecord.vue";
import FieldSection from "./FieldSection.vue";

/**
 * What an automation an agent made does that its user has to approve first.
 */

// ----------[ Setup ]----------

defineProps<{
    approvals: AutomationApprovalData[];
}>();
</script>

<template>
    <FieldSection :title="translate('automation.frontend.draft.approval')" data-approval>
        <template v-for="approval in approvals" :key="approval.title">
            <FieldRecord
                :icon="approval.icon"
                :title="approval.title"
                :line="approval.line"
                is-warning
                class="not-first:border-t not-first:border-line"
            >
                <span class="text-small text-tone-warn">{{ translate("automation.frontend.draft.needs_you") }}</span>
            </FieldRecord>
        </template>
    </FieldSection>
</template>
