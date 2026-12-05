<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import type { ProblemHelpData, ProblemListItemData } from "@generated/types/problems";
import type { ProblemHelpChoice, ProblemPicker } from "./problemTypes";

/**
 * Ask for help: which agent helps with the problem, each shown with its state; a search and pages when there are more
 * agents than one page; an optional plain note that stays when a refused send asks for another choice. Send waits for
 * a choice and Cancel sends nothing.
 */
const props = defineProps<{
    problem: ProblemListItemData;
    page?: ProblemHelpData;
    busy: boolean;
    error: string;
}>();
const emit = defineEmits<{
    close: [];
    send: [ProblemHelpChoice, string];
    read: [ProblemPicker];
}>();

const picked = ref("");
const query = ref("");
const note = ref("");
const canSend = computed(() => picked.value !== "");

// A refusal reads the choices again; the note the owner wrote stays.
watch(
    () => props.error,
    (refusal) => refusal && emit("read", { query: query.value }),
);

function find(): void {
    emit("read", { query: query.value });
}

function send(): void {
    const selected = props.page?.recipients.find((recipient) => recipient.id === picked.value);

    if (selected) {
        emit("send", { actorId: selected.id, expectedSessionId: selected.expectedSessionId }, note.value);
    }
}
</script>

<template>
    <Dialog open title="Ask for help" size="sm" mobile-sheet initial-focus="[data-agent-search]" @close="emit('close')">
        <form class="space-y-3" data-problem-help @submit.prevent="send">
            <p class="m-0 font-medium text-text">{{ problem.title }}</p>
            <p class="m-0 text-small text-text-3">
                The agent gets the problem, what happened and what was tried in its chat.
            </p>
            <div class="flex gap-2">
                <Input
                    v-model="query"
                    aria-label="Find an agent"
                    data-agent-search
                    class="min-w-0 flex-1"
                    maxlength="100"
                    placeholder="Find an agent"
                    @keydown.enter.prevent="find"
                />
                <Button size="sm" @click="find">Find</Button>
            </div>
            <fieldset class="m-0 space-y-1 border-0 p-0">
                <legend class="sr-only">Who helps</legend>
                <template v-for="recipient in page?.recipients" :key="recipient.id">
                    <label class="flex items-center gap-2 text-small" data-problem-recipient>
                        <Input
                            choice="radio"
                            name="recipient"
                            :value="recipient.id"
                            :checked="picked === recipient.id"
                            @change="picked = recipient.id"
                        />
                        <span class="flex-1">{{ recipient.label }}</span>
                        <span class="text-meta text-text-3">{{ recipient.state }}</span>
                    </label>
                </template>
            </fieldset>
            <template v-if="page?.previous || page?.next">
                <nav aria-label="Agent pages" class="flex gap-2">
                    <template v-if="page.previous">
                        <IconButton icon="back" size="sm" label="The page before" @click="emit('read', { query, cursor: page.previous })" />
                    </template>
                    <template v-if="page.next">
                        <Button size="sm" @click="emit('read', { query, cursor: page.next })">More agents</Button>
                    </template>
                </nav>
            </template>
            <label class="block text-meta text-text-3">
                A note for it (optional)
                <Textarea v-model="note" data-problem-note maxlength="4000" class="mt-1 w-full" />
            </label>
            <template v-if="error">
                <p role="alert" class="m-0 text-small text-danger">
                    {{ error }}
                </p>
            </template>
            <div class="flex justify-end gap-2">
                <Button size="sm" @click="emit('close')">Cancel</Button>
                <Button
                    type="submit"
                    size="sm"
                    variant="primary"
                    :disabled="!canSend || busy"
                    :pending="busy"
                    data-problem-send
                >
                    Send
                </Button>
            </div>
        </form>
    </Dialog>
</template>
