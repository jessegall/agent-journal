<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import Field from "@components/form/Field.vue";
import Textarea from "@components/form/Textarea.vue";
import { nextTick, ref, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import { useKeyedForm } from "@shared/keyedPost";
import Dialog from "@components/dialog/Dialog.vue";
import SendNotices from "@components/record/SendNotices.vue";
import UnknownOutcomeActions from "./UnknownOutcomeActions.vue";
import { useRecordQuery } from "@shared/useRecordQuery";
import { cancelPlan as cancelRoute, finishPlan as finishRoute } from "@generated/routes/plans";
import type { PlanStatus } from "@generated/types/plans";
import { useHostKey } from "@shared/hostKey";

/**
 * Cancels a plan with a reason or finishes it with a note, in a dialog that names it, posting the revision and state
 * read on screen. A refusal closes the dialog with the domain's words and reads the plan again; a lost answer shows
 * Outcome unknown and Check plan.
 */
const props = defineProps<{
    change: "cancel" | "finish";
    number: string;
    revision: number;
    state: PlanStatus;
}>();
const emit = defineEmits<{ close: []; refused: [message: string] }>();

const pane = useHostKey();
const reload = useRecordQuery();
const textField = useTemplateRef<InstanceType<typeof Textarea>>("textField");
const text = ref("");
const refusal = ref("");
const status = ref<"editing" | "sending" | "unknown">("editing");
const keyed = useKeyedForm();

async function send(): Promise<void> {
    if (text.value.trim() === "") {
        refusal.value = props.change === "cancel" ? "Give the reason." : "Say what the plan achieved.";
        await nextTick();
        textField.value?.focus();

        return;
    }

    status.value = "sending";
    keyed.send(
        (props.change === "cancel" ? cancelRoute : finishRoute).url({ plan: props.number }),
        { revision: String(props.revision), state: props.state, text: text.value },
        crypto.randomUUID(),
        {
            onAccepted: () => emit("close"),
            onRefused: (message) => {
                emit("refused", message ?? "This was refused.");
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
        :title="change === 'cancel' ? `Cancel plan ${number}` : `Finish plan ${number}`"
        @close="emit('close')"
    >
        <Stack gap="wide">
            <p class="text-body text-text-2">
                {{
                    change === "cancel"
                        ? `Plan ${number} will end as cancelled. Its tasks and assignments keep their state.`
                        : `Plan ${number} will end as done; every task in it is finished or cancelled.`
                }}
            </p>
            <Field :label="change === 'cancel' ? 'Reason' : 'What the plan achieved'" v-slot="{ id, describedBy, invalid }">
                <Textarea :id="id" :aria-describedby="describedBy" :invalid="invalid" ref="textField" v-model="text" :rows="3" />
            </Field>
            <SendNotices
                :refusal="refusal"
                :is-unknown="status === 'unknown'"
                unknown="the plan may or may not have changed."
            />
        </Stack>
        <template #footer>
            <Button @click="emit('close')">Keep the plan as it is</Button>
            <template v-if="status === 'unknown'">
                <UnknownOutcomeActions
                    check-label="Check plan"
                    @check="reload({}, { onNetworkError: () => false, onHttpException: () => false })"
                    @resend="sendAgain"
                />
            </template>
            <template v-else>
                <Button
                    :variant="change === 'cancel' ? 'danger' : 'primary'"
                    :pending="status === 'sending'"
                    @click="send"
                    >{{ change === "cancel" ? "Cancel plan" : "Finish plan" }}</Button
                >
            </template>
        </template>
    </Dialog>
</template>
