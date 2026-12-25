<script setup lang="ts">
import { computed, nextTick, ref, shallowRef, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { messageTime } from "@shared/format";
import { useDismissal } from "@shared/useDismissal";
import MessageTicks from "./MessageTicks.vue";
import type { ChatConversationData, ChatMessageEntryData } from "@generated/types/chat";

/**
 * The line under a message with what can be done with it, its menu, its time and, for the viewer's own message, its
 * ticks. The time comes first under another actor's message and last under the viewer's own. It always takes its room,
 * and shows while the pointer or the focus is on the message, or all the time when it is asked to. The choices of a control stand in its place until one is chosen, or a press beside them or Escape puts it back.
 */

// ----------[ Types ]----------

type MenuItemData = ChatConversationData["messageControls"][number];

// ----------[ Setup ]----------

const props = defineProps<{
    message: ChatMessageEntryData;
    controls: MenuItemData[];
    menuMark: string;
    isShown: boolean;
}>();

const emit = defineEmits<{
    run: [control: MenuItemData];
}>();

// ----------[ State ]----------

const choices = shallowRef<MenuItemData[]>([]);
const openedKey = ref("");
const line = useTemplateRef<HTMLElement>("line");

// ----------[ Composables ]----------

const dismissal = useDismissal({ isInside, dismiss, close });

// ----------[ Computed ]----------

const isChoosing = computed(() => choices.value.length > 0);
const time = computed(() => messageTime(props.message.at, new Date()));

// ----------[ Watchers ]----------

watch(isChoosing, keepFocus);

// ----------[ Methods ]----------

function isInside(target: Node | null): boolean {
    return line.value?.contains(target) === true;
}

function dismiss(): void {
    choices.value = [];
}

function close(): void {
    dismiss();
    void nextTick(() => line.value?.querySelector<HTMLElement>(`[data-chat-control="${openedKey.value}"]`)?.focus());
}

async function keepFocus(isOpen: boolean): Promise<void> {
    if (!isOpen) return dismissal.forget();

    dismissal.listen();
    await nextTick();
    line.value?.querySelector("button")?.focus();
}

function choose(control: MenuItemData): void {
    choices.value = control.items;
    openedKey.value = control.key;

    if (control.items.length === 0) emit("run", control);
}
</script>

<template>
    <div
        ref="line"
        class="flex h-6 items-center gap-0.5 transition-opacity duration-(--duration-hover) group-focus-within/message:opacity-100 group-hover/message:opacity-100"
        :class="[message.isByViewer ? 'self-end' : 'self-start', isShown || isChoosing ? 'opacity-100' : 'opacity-0']"
        data-chat-message-actions
    >
        <template v-if="isChoosing">
            <template v-for="choice in choices" :key="choice.key">
                <BaseButton size="small" class="px-1.5" :data-chat-reaction-choice="choice.key" @click="choose(choice)">
                    {{ choice.label }}
                </BaseButton>
            </template>
        </template>
        <template v-else>
            <template v-for="control in controls" :key="control.key">
                <IconButton
                    :icon="control.icon ?? 'dots'"
                    size="xs"
                    :label="control.label"
                    :data-chat-control="control.key"
                    @click="choose(control)"
                />
            </template>
            <ItemMenuButton :mark="menuMark" :subject="message.author.name" />
            <span
                class="text-meta whitespace-nowrap text-text-3 tabular-nums"
                :class="message.isByViewer ? 'px-1.5' : 'order-first pr-1.5'"
                data-chat-time
            >
                {{ time }}
            </span>
            <template v-if="message.isByViewer">
                <MessageTicks :delivery="message.delivery" />
            </template>
        </template>
    </div>
</template>
