<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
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

const MARK_LOOK = "text-xs italic text-gray-500";
const MESSAGE_LOOK = "whitespace-pre-wrap rounded bg-gray-100 px-3 py-2";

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
                <form class="flex gap-2 border-t border-gray-200 p-3" @submit.prevent="writeMessage">
                    <textarea
                        v-model="form.body"
                        name="body"
                        rows="2"
                        class="flex-1 rounded border border-gray-300 p-2"
                        :placeholder="composer.placeholder"
                        @keydown.enter.exact.prevent="writeMessage"
                    />
                    <button type="submit" class="rounded bg-gray-900 px-4 text-white" :disabled="form.processing">
                        {{ composer.send }}
                    </button>
                </form>
            </div>
        </template>
    </ListPageLayout>
</template>
