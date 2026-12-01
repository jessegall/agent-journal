<script setup lang="ts">
import { ref } from "vue";
import Button from "@library/Button";
import Input from "@library/Input";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { block, cancel, start } from "@generated/routes/tasks";
import type { TaskReaderData } from "@generated/types/tasks";

/**
 * What the reader may do with the task: Start, or why it cannot, and Block and Cancel with their reason when allowed.
 * Each is one keyed change of the task at the revision and run the reader shows; a refusal shows under the actions.
 */
const props = defineProps<{ task: TaskReaderData }>();

const ROUTES = { start, block, cancel } as const;
type Change = keyof typeof ROUTES;

const pending = ref<Change | null>(null);
const asking = ref<Change | null>(null);
const reason = ref("");
const refusal = ref<string | null>(null);

function send(change: Change): void {
    pending.value = change;
    refusal.value = null;
    const data = {
        revision: props.task.revision,
        run: props.task.actions.runNumber,
        ...(change === "start" ? {} : { reason: reason.value }),
    };
    keyedPost(ROUTES[change].url(props.task.number), data, newRequestId(), {
        onAccepted: () => {
            asking.value = null;
            reason.value = "";
        },
        onRefused: (words) => (refusal.value = words),
        onUncertain: () => undefined,
        onFinish: () => (pending.value = null),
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
                    :pending="pending === 'start'"
                    data-task-start
                    @click="send('start')"
                    >Start</Button
                >
            </template>
            <template v-else-if="task.actions.offersStart">
                <Button size="small" disabled :title="task.actions.startReason" data-task-start>Start</Button>
            </template>
            <template v-if="task.actions.canBlock">
                <Button size="small" data-task-block @click="asking = 'block'">Block</Button>
            </template>
            <template v-if="task.actions.canCancel">
                <Button size="small" data-task-cancel @click="asking = 'cancel'">Cancel</Button>
            </template>
        </div>
        <template v-if="task.actions.offersStart && !task.actions.canStart && task.actions.startReason">
            <p class="text-small text-text-3">{{ task.actions.startReason }}</p>
        </template>
        <template v-if="asking">
            <form class="flex items-center gap-2" @submit.prevent="send(asking)">
                <Input
                    v-model="reason"
                    :aria-label="asking === 'block' ? 'Why it is blocked' : 'Why it is cancelled'"
                    placeholder="Reason"
                />
                <Button type="submit" size="small" :pending="pending === asking">{{
                    asking === "block" ? "Block" : "Cancel task"
                }}</Button>
            </form>
        </template>
        <template v-if="refusal"
            ><p role="alert" class="text-small text-danger">{{ refusal }}</p></template
        >
    </div>
</template>
