<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import ListBox from "@components/list/ListBox.vue";
import { translate } from "@shared/translate";
import type { ChatTabData } from "@generated/types/chat";
import { OVER_ANY_PAGE, useChatSwitcher } from "../../composables/useChatSwitcher";
import ChatChooserItem from "./ChatChooserItem.vue";
import ChatChooserKeys from "./ChatChooserKeys.vue";
import ChatChooserNewItem from "./ChatChooserNewItem.vue";

/**
 * The list to open a chat from over any page: find one by its name, or start a new one on its own page. The chat the viewer
 * was in last is chosen already, so Enter brings it back. Another use names the list, may leave out the new one and may
 * withhold chats.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label?: string;
        hasNewChat?: boolean;
        withheldKeys?: string[];
    }>(),
    {
        label: undefined,
        hasNewChat: true,
        withheldKeys: () => [],
    },
);

const emit = defineEmits<{
    open: [key: string];
    close: [];
}>();

const LIST_ID = `open-chat-${useId()}`;
const NEW_CHAT_ID = `${LIST_ID}-new`;
const LABEL = props.label ?? translate("chat.frontend.open_chat.label");
const FIND_LABEL = translate("chat.frontend.menu.chat_switcher.find");

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { words, typed, choices, isLoading, start } = useChatSwitcher(OVER_ANY_PAGE);

// ----------[ Computed ]----------

const isSearching = computed(() => typed.value !== "");

const groups = computed(() =>
    (choices.value?.groups ?? [])
        .map((group) => ({ ...group, items: group.items.filter(({ key }) => !props.withheldKeys.includes(key)) }))
        .filter((group) => group.items.length > 0),
);

const items = computed(() => groups.value.flatMap((group) => group.items));
const hasNone = computed(() => isSearching.value && !isLoading.value && items.value.length === 0);

const newChatLabel = computed(() =>
    isSearching.value
        ? translate("chat.frontend.menu.chat_switcher.new_chat_named", { words: typed.value })
        : translate("chat.frontend.menu.chat_switcher.new_chat"),
);

// ----------[ Watchers ]----------

watch(choices, chooseStartingItem, { immediate: true });

// ----------[ Lifecycle ]----------

onMounted(start);

// ----------[ Methods ]----------

function itemId(key: string): string {
    return `${LIST_ID}-${key}`;
}

function chooseStartingItem(): void {
    const previous = items.value.find(({ key }) => key === choices.value?.previousKey);
    const first = isSearching.value ? items.value[0] : (previous ?? items.value[0]);

    const fallback = props.hasNewChat ? NEW_CHAT_ID : null;

    activeId.value = first ? itemId(first.key) : fallback;
}

function choose(chat: ChatTabData): void {
    emit("close");
    emit("open", chat.key);
}

function startChat(): void {
    const href = choices.value?.newChatHref;

    if (href === undefined) return;

    emit("close");
    router.visit(isSearching.value ? `${href}?name=${encodeURIComponent(typed.value)}` : href);
}

function press(event: KeyboardEvent): void {
    if (["ArrowDown", "ArrowUp", "Enter"].includes(event.key)) list.value?.controlKeys(event);
}
</script>

<template>
    <Dialog open :title="LABEL" :header="false" initial-focus="[data-find-chat]" @close="emit('close')">
        <div class="flex flex-col" data-chat-chooser @keydown="press">
            <div class="flex h-13 items-center gap-2.5 pr-3 pl-4 text-text-3 max-[760px]:h-15">
                <Icon name="search" :size="16" />
                <Input
                    v-model="words"
                    bare
                    data-find-chat
                    data-focus-on-dialog
                    type="text"
                    autocomplete="off"
                    :aria-label="FIND_LABEL"
                    :aria-controls="LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="FIND_LABEL"
                    class="min-w-0 flex-1 text-title"
                />
                <IconButton icon="close" :label="translate('core.frontend.words.close')" @click="emit('close')" />
            </div>
            <ListBox
                :id="LIST_ID"
                ref="list"
                v-model:active-id="activeId"
                size="bare"
                :label="translate('chat.frontend.menu.chat_switcher.label')"
                :aria-busy="isLoading"
                class="max-h-[60dvh] overflow-y-auto px-2 pb-2"
            >
                <template v-for="group in groups" :key="group.label">
                    <template v-if="!isSearching">
                        <GroupLabel place="menu">{{ group.label }}</GroupLabel>
                    </template>
                    <template v-for="chat in group.items" :key="chat.key">
                        <ChatChooserItem :id="itemId(chat.key)" :chat="chat" :words="typed" @choose="choose(chat)" />
                    </template>
                </template>
                <template v-if="hasNone">
                    <EmptyState density="compact" :title="translate('chat.frontend.menu.chat_switcher.none')" />
                </template>
                <template v-if="choices && hasNewChat">
                    <ChatChooserNewItem :id="NEW_CHAT_ID" :label="newChatLabel" @choose="startChat" />
                </template>
            </ListBox>
            <ChatChooserKeys />
        </div>
    </Dialog>
</template>
