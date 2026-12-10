<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import Button from "@components/button/Button.vue";
import Textarea from "@components/form/Textarea.vue";
import { newRequestId } from "@shared/requestId";
import { restoreRule, retireRule } from "@generated/routes/processes";
import type { RequestWindowData } from "@generated/types/processes";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { computed, ref } from "vue";

/**
 * The owner's actions on the rule the request uses: retire it with a reason, or restore one of its earlier revisions
 * as a new proposal. Each names the revision in use the owner read.
 */
const props = defineProps<{ data: RequestWindowData; ruleId: string }>();

const reason = ref("");
const previousRevisions = computed(() => Array.from({ length: props.data.activeRevision - 1 }, (_, index) => index + 1));

const retirement = useKeyedForm();
const restoration = useKeyedForm();

function retire(): void {
    if (retirement.uncertain.value !== undefined) {
        void retirement.retry();

        return;
    }

    if (retirement.busy.value) {
        return;
    }

    retirement.send(retireRule({ rule: props.ruleId }), {
        expected_revision: props.data.activeRevision,
        reason: reason.value,
    }, {});
}

function restore(revision: number): void {
    if (restoration.uncertain.value !== undefined) {
        void restoration.retry();

        return;
    }

    if (restoration.busy.value) {
        return;
    }

    restoration.send(restoreRule({ rule: props.ruleId }), {
        from_revision: revision,
        expected_revision: props.data.activeRevision,
        request_id: newRequestId(),
    }, {});
}
</script>

<template>
    <Stack aria-label="The rule in use" @submit.prevent="retire" as="form">
        <label class="flex flex-col">
            <span>Reason to retire it</span>
            <Textarea v-model="reason" :rows="2" />
        </label>
        <div class="flex flex-wrap gap-2">
            <Button variant="bordered" type="submit" :disabled="reason === '' || retirement.busy.value">
                Retire revision {{ data.activeRevision }}
            </Button>
            <ReceiptRecovery :action="retirement" />
            <template v-for="revision in previousRevisions" :key="revision">
                <Button variant="bordered" :disabled="restoration.busy.value" @click="restore(revision)">
                    Restore revision {{ revision }}
                </Button>
            </template>
            <ReceiptRecovery :action="restoration" />
        </div>
    </Stack>
</template>
