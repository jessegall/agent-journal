<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { ChatFileEditData } from "@generated/types/chat";

/**
 * The files a chat's agent changed, newest first: each a card, or a flush row, with its path, the lines it added and
 * removed, and its first changed lines, which open to all of them unless every line shows already.
 */
const props = withDefaults(
    defineProps<{
        edits: ChatFileEditData[] | undefined;
        emptyText: string;
        emptyLine: string;
        emptyIcon: IconName;
        isFlush?: boolean;
        showsEveryLine?: boolean;
    }>(),
    { isFlush: false, showsEveryLine: false },
);

// The lines a card shows until it is opened.
const SHOWN_ITEMS = 5;
const openKeys = ref(new Set<string>());

function toggle(key: string): void {
    const keys = new Set(openKeys.value);

    if (!keys.delete(key)) {
        keys.add(key);
    }

    openKeys.value = keys;
}

function isWhole(edit: ChatFileEditData): boolean {
    return props.showsEveryLine || openKeys.value.has(edit.key);
}

function itemsOf(edit: ChatFileEditData): ChatFileEditData["change"]["entries"] {
    return isWhole(edit) ? edit.change.entries : edit.change.entries.slice(0, SHOWN_ITEMS);
}

function itemClass(type: string): string {
    if (type === "add") return "bg-tone-good/10 text-tone-good";
    if (type === "del") return "bg-danger/10 text-danger";

    return "text-text-3";
}

function itemSign(type: string): string {
    if (type === "add") return "+";
    if (type === "del") return "-";

    return " ";
}
</script>

<template>
    <template v-if="edits === undefined">
        <div class="flex justify-center p-4"><Spinner /></div>
    </template>
    <template v-else-if="edits.length === 0">
        <EmptyState density="panel" fill :icon="emptyIcon" :title="emptyText" :text="emptyLine" />
    </template>
    <template v-else>
        <ol class="flex flex-col" :class="isFlush ? '' : 'gap-3 p-3'" data-chat-file-edits>
            <template v-for="edit in edits" :key="edit.key">
                <li
                    class="overflow-hidden bg-bg"
                    :class="isFlush ? 'border-b border-line' : 'rounded-md border border-line shadow-sm'"
                    data-chat-file-edit
                >
                    <div class="flex items-center gap-2 border-b border-line bg-bg-2 px-3 py-1.5 text-small">
                        <span class="min-w-0 flex-1 truncate font-mono text-text-2" :title="edit.change.path">{{
                            edit.change.path
                        }}</span>
                        <span class="text-tone-good tabular-nums" data-chat-file-edit-added
                            >+{{ edit.change.added }}</span
                        >
                        <span class="text-danger tabular-nums" data-chat-file-edit-removed
                            >-{{ edit.change.removed }}</span
                        >
                    </div>
                    <pre class="overflow-x-auto py-1 font-mono text-[11.5px] leading-[1.6]"><template
                        v-for="(row, index) in itemsOf(edit)"
                        :key="index"
                    ><span class="block px-3 whitespace-pre" :class="itemClass(row.type)" data-chat-diff-row>{{ itemSign(row.type) }} {{ row.text }}</span></template></pre>
                    <template v-if="!showsEveryLine && edit.change.entries.length > SHOWN_ITEMS">
                        <Button
                            variant="bare"
                            class="w-full border-t border-line px-3 py-1 text-left text-badge text-text-3 hover:text-text-2"
                            data-chat-file-edit-toggle
                            @click="toggle(edit.key)"
                        >
                            {{
                                openKeys.has(edit.key)
                                    ? "Show fewer lines"
                                    : `Show all ${edit.change.entries.length} lines`
                            }}
                        </Button>
                    </template>
                </li>
            </template>
        </ol>
    </template>
</template>
