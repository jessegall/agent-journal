<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { ChatFileEditData } from "@generated/types/chat";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import { useShownPaths } from "@shared/shownPath";

/**
 * One file a chat's agent changed: its path, the lines it added and removed, and its first changed lines, which open to
 * all of them unless every line shows already.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    edit: ChatFileEditData;
    isFlush: boolean;
    showsEveryLine: boolean;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const { shown } = useShownPaths();

const editTarget = useMenuTarget(() => ({
    ...splitMark(props.edit.contextMenu?.mark ?? ""),
    capabilities: props.showsEveryLine ? [] : [provideMenuCapability(expandable, { isExpanded: isOpen.value, toggle })],
}));

// ----------[ Computed ]----------

const shownEntries = computed(() => {
    const entries = props.edit.change.entries;

    return props.showsEveryLine || isOpen.value || !props.edit.isLong
        ? entries
        : entries.slice(0, props.edit.shownLines);
});

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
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
    <li
        class="overflow-hidden bg-bg"
        :class="isFlush ? 'border-b border-line' : 'rounded-md border border-line shadow-sm'"
        data-chat-file-edit
    >
        <div
            class="flex items-center gap-2 border-b border-line bg-bg-2 px-3 py-1.5 text-small"
            :data-context-menu="edit.contextMenu ? editTarget.mark : undefined"
        >
            <span class="min-w-0 flex-1 truncate font-mono text-text-2" :title="edit.change.path">
                {{ shown(edit.change.path) }}
            </span>
            <span class="text-tone-good tabular-nums" data-chat-file-edit-added>+{{ edit.change.added }}</span>
            <span class="text-danger tabular-nums" data-chat-file-edit-removed>-{{ edit.change.removed }}</span>
            <template v-if="edit.contextMenu">
                <ItemMenuButton :mark="editTarget.mark" :subject="shown(edit.change.path)" />
            </template>
        </div>
        <pre class="overflow-x-auto py-1 font-mono text-[11.5px] leading-[1.6]"><template
            v-for="(row, index) in shownEntries"
            :key="index"
        ><span class="block px-3 whitespace-pre" :class="itemClass(row.type)" data-chat-diff-row v-text="`${itemSign(row.type)} ${row.text}`" /></template></pre>
        <template v-if="!showsEveryLine && edit.isLong">
            <BaseButton
                class="w-full border-t border-line px-3 py-1 text-left text-badge text-text-3 hover:text-text-2"
                data-chat-file-edit-toggle
                @click="toggle"
            >
                {{ isOpen ? edit.showFewerLabel : edit.showAllLabel }}
            </BaseButton>
        </template>
    </li>
</template>
