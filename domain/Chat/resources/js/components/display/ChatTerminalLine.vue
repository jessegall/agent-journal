<script setup lang="ts">
import { useElementVisibility } from "@vueuse/core";
import { computed, useTemplateRef, watch } from "vue";
import CommandOutput from "./CommandOutput.vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { ChatTerminalLineData } from "@generated/types/chat";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { expandable, provideMenuCapability } from "@shared/menuActions";
import { translate } from "@shared/translate";
import { splitMark } from "@shared/menuTarget";
import { useMenuTarget } from "@shared/useContextMenu";
import { useShownPaths } from "@shared/shownPath";

/**
 * One command in the terminal beside a chat, opening to the whole command with what it printed; its menu does the same
 * and copies the command. What it printed is read once the open line is in sight.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: ChatTerminalLineData;
    isOpen: boolean;
    readOutput?: string | null;
    hasFailed?: boolean;
}>();

const emit = defineEmits<{
    turn: [];
    read: [];
}>();

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const isInSight = useElementVisibility(root);

const lineTarget = useMenuTarget(() => ({
    ...splitMark(props.line.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(expandable, { isExpanded: props.isOpen, toggle: () => emit("turn") })],
}));

// ----------[ Computed ]----------

const output = computed(() => props.line.refusal ?? props.line.output ?? props.readOutput ?? null);

const isMissingOutput = computed(
    () => props.isOpen && props.line.isOutputLeftOut && props.line.refusal === null && props.readOutput === undefined,
);

// ----------[ Watchers ]----------

watch(
    () => isMissingOutput.value && isInSight.value,
    (isWanted) => {
        if (isWanted) emit("read");
    },
    { immediate: true },
);
</script>

<template>
    <li
        ref="root"
        class="group/line relative"
        :class="line.refusal === null ? '' : 'text-term-error'"
        :data-chat-terminal-line="line.prompt"
    >
        <BaseButton
            class="flex w-full min-w-0 items-baseline gap-2 px-3 text-left font-[inherit] hover:bg-white/5"
            :aria-expanded="isOpen"
            :data-context-menu="line.contextMenu ? lineTarget.mark : undefined"
            @click="emit('turn')"
        >
            <span class="shrink-0 text-term-dim select-none">{{ line.prompt }}</span>
            <template v-if="line.processLabel">
                <span class="shrink-0 text-term-dim">{{ line.processLabel }}</span>
            </template>
            <span
                class="min-w-0 flex-1"
                :class="isOpen ? 'break-words whitespace-pre-wrap' : 'truncate'"
                data-chat-terminal-text
                v-text="shown(line.text)"
            />
            <template v-if="line.refusal">
                <span class="shrink-0" data-chat-terminal-refused>
                    {{ translate("chat.frontend.display.terminal_line.refused") }}
                </span>
            </template>
        </BaseButton>
        <template v-if="line.contextMenu">
            <span
                class="absolute top-0 right-1 hidden group-focus-within/line:inline-flex group-hover/line:inline-flex"
            >
                <ItemMenuButton :mark="lineTarget.mark" :subject="shown(line.text)" />
            </span>
        </template>
        <template v-if="isOpen && output">
            <CommandOutput class="pl-7 text-term-out" :text="output" empty-text="" data-chat-terminal-output />
        </template>
        <template v-else-if="isMissingOutput">
            <p class="flex gap-2 pr-3 pb-1 pl-10 text-term-dim" role="status" data-chat-terminal-reading>
                <template v-if="hasFailed">
                    {{ translate("chat.frontend.display.terminal_line.load_failed") }}
                    <BaseButton class="font-[inherit] underline" @click="emit('read')">
                        {{ translate("core.frontend.words.retry") }}
                    </BaseButton>
                </template>
                <template v-else>{{ translate("chat.frontend.display.terminal_line.loading") }}</template>
            </p>
        </template>
    </li>
</template>
