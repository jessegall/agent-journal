<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Textarea from "@components/form/Textarea.vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import WriteChatMessageController from "@/actions/Domain/Chat/Http/Controllers/WriteChatMessageController";

/**
 * The chats, and one chat beside them: its messages and marks in order, and a box to write in it.
 */
type ChatEntry = { id: string; type: "message" | "mark"; actorId: string; text: string; at: string };

const props = defineProps<{
    results: InstanceType<typeof ListPageLayout>["$props"]["results"];
    frame: InstanceType<typeof ListPageLayout>["$props"]["frame"];
    filters: InstanceType<typeof ListPageLayout>["$props"]["filters"];
    selectedKey: string | null;
    entries?: ChatEntry[];
    composer?: { placeholder: string; send: string };
}>();

const MARK_LOOK = "text-badge italic text-text-3";
const MESSAGE_LOOK = "whitespace-pre-wrap rounded-md bg-raised px-3 py-2 text-body text-text";

const form = useForm({ body: "" });

function writeMessage(): void {
    if (props.selectedKey === null) return;

    form.submit(WriteChatMessageController(props.selectedKey), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey">
        <template v-if="entries && composer" #reader>
            <div class="flex h-full flex-col">
                <ol class="flex-1 space-y-2 overflow-y-auto p-4">
                    <template v-for="entry in entries" :key="entry.id">
                        <li :class="entry.type === 'mark' ? MARK_LOOK : MESSAGE_LOOK">{{ entry.text }}</li>
                    </template>
                </ol>
                <form class="flex items-end gap-2 border-t border-line p-3" @submit.prevent="writeMessage">
                    <Textarea
                        v-model="form.body"
                        name="body"
                        :rows="2"
                        bare
                        text="body"
                        class="flex-1"
                        :placeholder="composer.placeholder"
                        @keydown.enter.exact.prevent="writeMessage"
                    />
                    <Button type="submit" variant="primary" :pending="form.processing">{{ composer.send }}</Button>
                </form>
            </div>
        </template>
    </ListPageLayout>
</template>
