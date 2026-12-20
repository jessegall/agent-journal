<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import type { ChatTabData } from "@generated/types/chat";
import { useChatChoices } from "../../composables/useChatChoices";
import ChatChoiceAction from "./ChatChoiceAction.vue";
import ChatChoiceItem from "./ChatChoiceItem.vue";

/**
 * The list of chats under the open chat's tab: find a chat by its name, start a new one, and the chats that need you, the
 * open ones and a few recent ones. The chat you were in before is the one Enter opens. The words you typed make a new
 * chat when no chat has that name.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    anchor: HTMLElement | null;
    currentKey: string;
}>();

const open = defineModel<boolean>("open", { default: false });

const LIST_ID = `chat-find-${useId()}`;
const NEW_CHAT_ID = `${LIST_ID}-new`;
const LAST_ITEM_ID = `${LIST_ID}-last`;

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof Input>>("input");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { words, typed, choices, isLoading, start } = useChatChoices();

// ----------[ Computed ]----------

const isSearching = computed(() => typed.value !== "");
const items = computed(() => choices.value?.groups.flatMap((group) => group.items) ?? []);
const hasNone = computed(() => isSearching.value && !isLoading.value && items.value.length === 0);
const newChatHref = computed(() => choices.value?.newChatHref ?? "");
const namedChatHref = computed(() => `${newChatHref.value}?name=${encodeURIComponent(typed.value)}`);

// ----------[ Watchers ]----------

watch(open, (isOpen) => isOpen && start());
watch(() => choices.value, chooseStartingItem);

// ----------[ Methods ]----------

function itemId(chat: ChatTabData): string {
    return `${LIST_ID}-${chat.key}`;
}

function chooseStartingItem(): void {
    const previous = choices.value?.previousKey;
    const firstItem = items.value[0];

    if (isSearching.value) {
        activeId.value = firstItem ? itemId(firstItem) : LAST_ITEM_ID;

        return;
    }

    activeId.value = previous ? `${LIST_ID}-${previous}` : NEW_CHAT_ID;
}

function focusInput(): void {
    void nextTick(() => input.value?.focus());
}

function press(event: KeyboardEvent): void {
    if (["ArrowDown", "ArrowUp", "Home", "End"].includes(event.key)) {
        list.value?.controlKeys(event);

        return;
    }

    if (event.key === "Enter") {
        event.preventDefault();
        list.value?.chooseActive();
    }
}
</script>

<template>
    <Popover
        v-model:open="open"
        :label="translate('chat.frontend.layout.chat_choices.label')"
        :invoker="anchor"
        :width="320"
        keeps-mounted
        @placed="focusInput"
    >
        <div class="flex flex-col p-1.5" data-chat-choices @keydown="press">
            <label class="flex h-8 items-center gap-2 px-2 text-text-3">
                <Icon name="search" size="md" />
                <Input
                    ref="input"
                    v-model="words"
                    bare
                    type="search"
                    autocomplete="off"
                    class="min-w-0 flex-1 text-field text-text"
                    :aria-label="translate('chat.frontend.layout.chat_choices.find')"
                    :aria-controls="LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="translate('chat.frontend.layout.chat_choices.find')"
                />
            </label>
            <MenuSeparator />
            <ListBox
                :id="LIST_ID"
                ref="list"
                v-model:active-id="activeId"
                size="bare"
                :label="translate('chat.frontend.layout.chat_choices.label')"
                :aria-busy="isLoading"
                class="max-h-[392px] overflow-y-auto"
            >
                <template v-if="!isSearching">
                    <ChatChoiceAction :id="NEW_CHAT_ID" icon="plus" :href="newChatHref" @click="open = false">
                        {{ translate("chat.frontend.layout.chat_choices.new_chat") }}
                    </ChatChoiceAction>
                </template>
                <template v-for="group in choices?.groups ?? []" :key="group.label">
                    <GroupLabel place="menu">{{ group.label }}</GroupLabel>
                    <template v-for="chat in group.items" :key="chat.key">
                        <ChatChoiceItem
                            :id="itemId(chat)"
                            :chat="chat"
                            :is-current="chat.key === currentKey"
                            @click="open = false"
                        />
                    </template>
                </template>
                <template v-if="hasNone">
                    <p class="px-2 py-2 text-field text-text-3">
                        {{ translate("chat.frontend.layout.chat_choices.none") }}
                    </p>
                </template>
            </ListBox>
            <MenuSeparator />
            <template v-if="isSearching">
                <ChatChoiceAction :id="LAST_ITEM_ID" icon="plus" :href="namedChatHref" @click="open = false">
                    <span class="truncate">
                        {{ translate("chat.frontend.layout.chat_choices.new_chat_named", { words: typed }) }}
                    </span>
                </ChatChoiceAction>
            </template>
            <template v-else>
                <ChatChoiceAction icon="list" :href="choices?.listHref" @click="open = false">
                    {{ translate("chat.frontend.layout.chat_choices.all_chats") }}
                    <template #end>
                        <span class="text-small text-text-3 tabular-nums">{{ choices?.chatCount }}</span>
                    </template>
                </ChatChoiceAction>
            </template>
        </div>
    </Popover>
</template>
