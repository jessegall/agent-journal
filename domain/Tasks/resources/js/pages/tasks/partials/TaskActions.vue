<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { block, cancel, finish, start } from "@generated/routes/tasks";
import type { TaskPageTargetData } from "@generated/types/tasks";
import HintText from "@components/Text/HintText.vue";

/**
 * What the reader may do with the task: Start, or why it cannot, Block and Cancel with their reason, and Finish with
 * what was done, each when allowed: one keyed change at the revision and run the reader shows, refusals below.
 */
const props = defineProps<{ task: TaskPageTargetData }>();

const ROUTES = { start, block, cancel, finish } as const;
type Change = keyof typeof ROUTES;

type RequestedChange = Exclude<Change, "start">;

/**
 * What each change that asks for words before it is sent labels its box with, shows in it and submits as.
 */
const REQUESTED: Record<RequestedChange, { label: string; placeholder: string; submit: string }> = {
    block: { label: "Why it is blocked", placeholder: "Reason", submit: "Block" },
    cancel: { label: "Why it is cancelled", placeholder: "Reason", submit: "Cancel task" },
    finish: { label: "What was done", placeholder: "What was done", submit: "Finish task" },
};

const { form, send: post, retry, uncertain, checkingReceipt } = useKeyedForm();
const changeSent = ref<Change>();
const asking = ref<RequestedChange | null>(null);
const reason = ref("");
const refusal = ref<string | null>(null);

function send(change: Change): void {
    if (form.processing || uncertain.value !== undefined) return;

    changeSent.value = change;
    refusal.value = null;
    const version = { revision: props.task.revision, run: props.task.actions.runNumber };
    const data = change === "start" ? version : { ...version, reason: reason.value };
    post(ROUTES[change].url(props.task.number), data, newRequestId(), {
        onAccepted: () => {
            asking.value = null;
            reason.value = "";
        },
        onRefused: (words) => (refusal.value = words),
        onUncertain: () => (refusal.value = "The journal did not confirm the change."),
    });
}
</script>

<template>
    <div class="flex flex-col items-end gap-2" data-task-actions>
        <div class="flex items-center gap-2">
            <template v-if="task.actions.canStart">
                <Button
                    variant="primary"
                    size="small"
                    :pending="form.processing && changeSent === 'start'"
                    data-task-start
                    @click="send('start')"
                    >Start</Button
                >
            </template>
            <template v-else-if="task.actions.offersStart">
                <Button size="small" disabled :title="task.actions.startReason" data-task-start>Start</Button>
            </template>
            <template v-if="task.actions.canFinish">
                <Button variant="primary" size="small" data-task-finish @click="asking = 'finish'">Finish</Button>
            </template>
            <template v-if="task.actions.canBlock">
                <Button size="small" data-task-block @click="asking = 'block'">Block</Button>
            </template>
            <template v-if="task.actions.canCancel">
                <Button size="small" data-task-cancel @click="asking = 'cancel'">Cancel</Button>
            </template>
        </div>
        <template v-if="task.actions.offersStart && !task.actions.canStart && task.actions.startReason">
            <HintText>{{ task.actions.startReason }}</HintText>
        </template>
        <template v-if="asking">
            <form class="flex items-center gap-2" @submit.prevent="send(asking)">
                <Input
                    v-model="reason"
                    :aria-label="REQUESTED[asking].label"
                    :placeholder="REQUESTED[asking].placeholder"
                />
                <Button type="submit" size="small" :pending="form.processing && changeSent === asking">{{ REQUESTED[asking].submit }}</Button>
            </form>
        </template>
        <Button v-if="uncertain" size="small" :pending="checkingReceipt" @click="retry">Check task change</Button>
        <p v-if="form.errors.command || refusal" role="alert" class="text-small text-danger">
            {{ form.errors.command ?? refusal }}
        </p>
    </div>
</template>
