<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import { keyedPost } from "@shared/keyedPost";
import Dialog from "@components/dialog/Dialog.vue";
import SendNotices from "@components/record/SendNotices.vue";
import OptionCards from "@components/form/OptionCards.vue";
import { useRecordQuery } from "@shared/useRecordQuery";
import { addWait, removeWait, skipWait } from "@generated/routes/tasks";
import type { TaskWaitChoiceData } from "@generated/types/tasks";
import { useHostProp } from "@shared/hostProp";
import HintText from "@components/Text/HintText.vue";
import ChoiceFieldset from "@components/form/ChoiceFieldset.vue";

/**
 * One change of a task's waits in a dialog that names the task and the effect: adding a prerequisite found by search,
 * removing a wait, or waiving one with a reason. It posts once under its request key; a refusal stays in the dialog and
 * a lost answer shows Outcome unknown.
 */
const props = defineProps<{
    change: "add" | "remove" | "skip";
    number: string;
    prerequisite: string | undefined;
    choices: TaskWaitChoiceData[];
}>();
const emit = defineEmits<{ close: [] }>();

const reload = useRecordQuery();
const pane = useHostProp();
const reasonField = useTemplateRef<InstanceType<typeof Textarea>>("reasonField");
const key = ref(crypto.randomUUID());
const search = ref("");
const chosen = ref(props.prerequisite ?? "");
const reason = ref("");
const choiceOptions = computed(() =>
    props.choices.map((choice) => ({
        value: choice.number,
        title: `Task ${choice.number}`,
        aside: "",
        description: choice.title,
    })),
);
const refusal = ref("");
const status = ref<"editing" | "sending" | "unknown">("editing");

watch(
    () => props.prerequisite,
    (number) => (chosen.value = number ?? ""),
);

const title = computed(
    () =>
        ({
            add: `Add a prerequisite to task ${props.number}`,
            remove: `Remove the wait of task ${props.number}`,
            skip: `Skip the wait of task ${props.number}`,
        })[props.change],
);
const effect = computed(
    () =>
        ({
            add: `Task ${props.number} will not be ready until the chosen task is finished.`,
            remove: `Task ${props.number} will no longer wait for task ${chosen.value}.`,
            skip: `Task ${props.number} will no longer wait for task ${chosen.value}; the reason is kept with the wait.`,
        })[props.change],
);

function find(): void {
    reload(
        { section: "waits", prerequisite_q: search.value },
        { onNetworkError: () => false, onHttpException: () => false },
    );
}

function routeOf(): string {
    const task = { task: props.number };

    return { add: addWait, remove: removeWait, skip: skipWait }[props.change].url(task);
}

function send(): void {
    refusal.value = "";
    status.value = "sending";
    keyedPost(
        routeOf(),
        props.change === "skip"
            ? { prerequisite: chosen.value, reason: reason.value }
            : { prerequisite: chosen.value },
        key.value,
        {
            onAccepted: () => emit("close"),
            onRefused: async (message) => {
                status.value = "editing";
                refusal.value = message ?? "This change was refused.";

                if (props.change === "skip" && reason.value.trim() === "") {
                    await nextTick();
                    reasonField.value?.focus();
                }
            },
            onUncertain: () => {
                status.value = "unknown";
            },
        },
        [pane],
    );
}

function checkTask(): void {
    reload({ section: "waits" }, { onNetworkError: () => false, onHttpException: () => false });
    emit("close");
}
</script>

<template>
    <Dialog :open="true" :title="title" @close="emit('close')">
        <Stack gap="wide">
            <p class="text-body text-text-2">{{ effect }}</p>
            <template v-if="change === 'add'">
                <form class="flex gap-2" role="search" @submit.prevent="find">
                    <Input
                        v-model="search"
                        type="search"
                        aria-label="Find a task"
                        placeholder="Find a task"
                        class="flex-1"
                    />
                    <Button type="submit" variant="bordered" size="small">Find</Button>
                </form>
                <ChoiceFieldset legend="Prerequisite">
                    <template v-if="choices.length === 0">
                        <HintText>Search for the task to wait for.</HintText>
                    </template>
                    <OptionCards
                        :model-value="chosen === '' ? null : chosen"
                        label="Prerequisite"
                        :options="choiceOptions"
                        @update:model-value="chosen = $event ?? ''"
                    />
                </ChoiceFieldset>
            </template>
            <template v-if="change === 'skip'">
                <Field label="Reason" v-slot="{ id, describedBy, invalid }">
                    <Textarea :id="id" :aria-describedby="describedBy" :invalid="invalid" ref="reasonField" v-model="reason" :rows="3" required />
                </Field>
            </template>
            <SendNotices
                :refusal="refusal"
                :is-unknown="status === 'unknown'"
                unknown="the change may or may not have been made."
            />
        </Stack>
        <template #footer>
            <Button @click="emit('close')">Cancel</Button>
            <template v-if="status === 'unknown'">
                <Button variant="bordered" @click="checkTask">Check task</Button>
            </template>
            <template v-else>
                <Button variant="primary" :pending="status === 'sending'" :disabled="chosen === ''" @click="send">{{
                    { add: "Add prerequisite", remove: "Remove wait", skip: "Skip wait" }[change]
                }}</Button>
            </template>
        </template>
    </Dialog>
</template>
