<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Input from "@components/form/Input.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import type { AttentionStatus, SettlementCard } from "@generated/types/documents";
import RecordShare from "../RecordShare.vue";

/**
 * A document's or report's Details tab: who edits it and whether it asks for attention, its settlements, Settle with a
 * reason while it is active, sent at the revision on screen, and Share.
 */
const props = defineProps<{
    label: string;
    editing: string;
    attention: AttentionStatus;
    settlements: SettlementCard[];
    settleUrl: string;
    revision: number;
}>();

const reason = ref("");
const { form: settlementForm, send, retry, uncertain, checkingReceipt } = useKeyedForm();
const refusal = ref<string | null>(null);

function settle(): void {
    if (settlementForm.processing) return;
    if (uncertain.value !== undefined) {
        void retry();

        return;
    }

    refusal.value = null;
    send(props.settleUrl, { revision: props.revision, reason: reason.value }, newRequestId(), {
        onAccepted: () => {
            reason.value = "";
            refusal.value = null;
        },
        onRefused: (words) => (refusal.value = words),
        onUncertain: () => (refusal.value = "Could not confirm the settlement."),
    });
}
</script>

<template>
    <div class="flex flex-col gap-4" data-record-details>
        <FactList>
            <FactItem term="Editing">{{ editing }}</FactItem>
            <FactItem term="Attention">{{ attention }}</FactItem>
        </FactList>
        <template v-if="settlements.length > 0">
            <ul class="flex flex-col gap-1 text-small" aria-label="Settlements">
                <template v-for="settlement in settlements" :key="settlement.settledAt">
                    <li>
                        <span class="text-text-3"
                            >Settled {{ settlement.settledAt }} by {{ settlement.actorType }}
                            {{ settlement.actorId }}</span
                        >
                        · {{ settlement.reason }}
                    </li>
                </template>
            </ul>
        </template>
        <template v-if="attention === 'active'">
            <form class="flex items-center gap-2" @submit.prevent="settle">
                <Input v-model="reason" aria-label="Why it needs no action" placeholder="Reason" />
                <Button type="submit" size="small" :pending="settlementForm.processing || checkingReceipt">
                    {{ uncertain ? "Check settlement" : "Settle" }}
                </Button>
            </form>
            <template v-if="refusal || settlementForm.errors.command"
                ><p role="alert" class="text-small text-danger">{{ settlementForm.errors.command ?? refusal }}</p></template
            >
        </template>
        <RecordShare :reference="label" />
    </div>
</template>
