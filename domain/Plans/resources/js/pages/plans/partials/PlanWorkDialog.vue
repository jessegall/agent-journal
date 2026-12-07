<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Stack from "@components/layout/Stack.vue";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import { useKeyedForm } from "@shared/keyedPost";
import Dialog from "@components/dialog/Dialog.vue";
import SendNotices from "@components/record/SendNotices.vue";
import UnknownOutcomeActions from "./UnknownOutcomeActions.vue";
import OptionCards from "@components/form/OptionCards.vue";
import { useRecordQuery } from "@shared/useRecordQuery";
import { assignWork, reassignWork } from "@generated/routes/plans";
import type { PlanWorkPreviewData } from "@generated/types/plans";
import { useHostKey } from "@shared/hostKey";
import HintText from "@components/Text/HintText.vue";
import ChoiceFieldset from "@components/form/ChoiceFieldset.vue";

/**
 * Assigns or reassigns a plan's work in a dialog: the dispatcher chooses an eligible worker, and the preview names the
 * scope, the holders and what moves; over the limit the confirm is off. A refusal keeps the dialog open with the
 * domain's words and fresh choices; nothing here starts a worker.
 */
const props = defineProps<{
    number: string;
    work: PlanWorkPreviewData;
    holder: { type: string; id: string; name: string; reference: string } | undefined;
}>();
const emit = defineEmits<{ close: [] }>();

const pane = useHostKey();
const reload = useRecordQuery();
const selected = ref<string | null>(null);
const recipientOptions = computed(() =>
    props.work.recipients.map((option) => ({
        value: `${option.type}:${option.id}`,
        title: option.name,
        aside: "",
        description: "",
    })),
);
const refusal = ref("");
const status = ref<"choosing" | "sending" | "unknown">("choosing");
const keyed = useKeyedForm();

const recipient = computed(() =>
    props.work.recipients.find((option) => `${option.type}:${option.id}` === selected.value),
);
const scope = computed(() => `Plan ${props.number}: ${props.work.phaseCount} phases, ${props.work.taskCount} tasks`);
const moves = computed(
    () => `${props.work.movingTasks} unfinished tasks move; ${props.work.stayingTasks} finished stay`,
);

function send(): void {
    const target = recipient.value;

    if (target === undefined) {
        return;
    }

    status.value = "sending";
    refusal.value = "";
    const fields: Record<string, string> = { recipient_type: target.type, recipient_id: target.id };

    if (props.holder !== undefined) {
        fields.expected_reference = props.holder.reference;
        fields.expected_holder_type = props.holder.type;
        fields.expected_holder_id = props.holder.id;
    }

    keyed.send(
        (props.holder === undefined ? assignWork : reassignWork).url({ plan: props.number }),
        fields,
        crypto.randomUUID(),
        {
            onAccepted: () => emit("close"),
            onRefused: (message) => {
                status.value = "choosing";
                selected.value = null;
                refusal.value = message ?? "This was refused.";
                reload({}, { onNetworkError: () => false, onHttpException: () => false });
            },
            onUncertain: () => {
                status.value = "unknown";
            },
        },
        [pane],
    );
}

/** Sends the same request again under its first key, after the receipt shows it never arrived. */
function sendAgain(): void {
    status.value = "sending";
    keyed.retry();
}
</script>

<template>
    <Dialog
        :open="true"
        :title="holder === undefined ? `Assign plan ${number}` : `Reassign plan ${number}`"
        @close="emit('close')"
    >
        <Stack gap="wide">
            <ChoiceFieldset legend="Worker">
                <template v-if="work.recipients.length === 0">
                    <HintText>No worker can take this work now.</HintText>
                </template>
                <OptionCards v-model="selected" label="Worker" :options="recipientOptions" />
            </ChoiceFieldset>
            <FactList compact>
                <FactItem term="Scope">{{ scope }}</FactItem>
                <FactItem term="Held by">{{ holder?.name ?? "Nobody" }}</FactItem>
                <FactItem term="Goes to">{{ recipient?.name ?? "Choose a worker" }}</FactItem>
                <FactItem term="Moves">{{ moves }}</FactItem>
            </FactList>
            <template v-if="work.isOverLimit">
                <p role="alert" class="text-small text-danger">Choose 1,000 items or fewer before assigning this work.</p>
            </template>
            <SendNotices
                :refusal="refusal"
                :is-unknown="status === 'unknown'"
                unknown="the work may or may not have moved."
            />
        </Stack>
        <template #footer>
            <Button @click="emit('close')">Keep it as it is</Button>
            <template v-if="status === 'unknown'">
                <UnknownOutcomeActions
                    check-label="Check plan"
                    @check="reload({}, { onNetworkError: () => false, onHttpException: () => false })"
                    @resend="sendAgain"
                />
            </template>
            <template v-else>
                <Button
                    variant="primary"
                    :pending="status === 'sending'"
                    :disabled="work.isOverLimit || recipient === undefined"
                    @click="send"
                    >{{ holder === undefined ? "Assign" : "Reassign" }}</Button
                >
            </template>
        </template>
    </Dialog>
</template>
