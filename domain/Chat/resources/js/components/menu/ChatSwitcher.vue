<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import { PHONE_WIDTH } from "@/composables/useSidebar";
import ListBox from "@components/list/ListBox.vue";
import MenuBody from "@components/menu/MenuBody.vue";
import MenuSearchField from "@components/menu/MenuSearchField.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import { useMediaMatch } from "@shared/useMediaMatch";
import type { ChatTabData } from "@generated/types/chat";
import { useChatSwitcher } from "../../composables/useChatSwitcher";
import ChatSwitcherAction from "./ChatSwitcherAction.vue";
import ChatSwitcherGroup from "./ChatSwitcherGroup.vue";

/**
 * The list of chats: find a chat by its name or its agent, start a new one, and the open chats and a few recent ones,
 * with those that need you first. Only the chats scroll. The chat you were in before is the one Enter opens, and the
 * words you typed make a new chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    anchor: HTMLElement | null;
    currentKey: string;
}>();

const open = defineModel<boolean>("open", { default: false });

const TOUCH_SCREEN = "(pointer: coarse)";
const LIST_ID = `chat-find-${useId()}`;
const NEW_CHAT_ID = `${LIST_ID}-new`;
const LAST_ITEM_ID = `${LIST_ID}-last`;
const ALL_CHATS_ID = `${LIST_ID}-all`;

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof MenuSearchField>>("input");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { words, typed, choices, isLoading, start } = useChatSwitcher();
const isTouch = useMediaMatch(TOUCH_SCREEN);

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
    if (window.matchMedia(PHONE_WIDTH).matches) return;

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
        :label="translate('chat.frontend.menu.chat_switcher.label')"
        :invoker="anchor"
        :width="360"
        keeps-mounted
        fills-phone
        @placed="focusInput"
    >
        <MenuBody data-chat-choices @keydown="press">
            <MenuSearchField
                ref="input"
                v-model="words"
                type="text"
                :label="translate('chat.frontend.menu.chat_switcher.find')"
                :aria-controls="LIST_ID"
                :aria-activedescendant="activeId ?? undefined"
            />
            <MenuSeparator />
            <ListBox
                :id="LIST_ID"
                ref="list"
                v-model:active-id="activeId"
                size="bare"
                :marks-active="!isTouch || isSearching"
                :label="translate('chat.frontend.menu.chat_switcher.label')"
                :aria-busy="isLoading"
            >
                <template v-if="!isSearching">
                    <ChatSwitcherAction :id="NEW_CHAT_ID" icon="plus" strong :href="newChatHref" @click="open = false">
                        {{ translate("chat.frontend.menu.chat_switcher.new_chat") }}
                    </ChatSwitcherAction>
                </template>
                <div class="max-h-[331px] overflow-y-auto pointer-coarse:max-h-[50dvh]" data-chat-groups>
                    <template v-for="group in choices?.groups ?? []" :key="group.label">
                        <ChatSwitcherGroup
                            :group="group"
                            :list-id="LIST_ID"
                            :current-key="currentKey"
                            :words="typed"
                            @choose="open = false"
                        />
                    </template>
                    <template v-if="hasNone">
                        <p class="px-2 py-2 text-field text-text-3">
                            {{ translate("chat.frontend.menu.chat_switcher.none") }}
                        </p>
                    </template>
                </div>
                <MenuSeparator />
                <template v-if="isSearching">
                    <ChatSwitcherAction
                        :id="LAST_ITEM_ID"
                        icon="plus"
                        strong
                        :href="namedChatHref"
                        @click="open = false"
                    >
                        {{ translate("chat.frontend.menu.chat_switcher.new_chat_named", { words: typed }) }}
                    </ChatSwitcherAction>
                </template>
                <template v-else>
                    <ChatSwitcherAction
                        :id="ALL_CHATS_ID"
                        icon="list"
                        :href="choices?.listHref"
                        :count="choices?.chatCount"
                        @click="open = false"
                    >
                        {{ translate("chat.frontend.menu.chat_switcher.all_chats") }}
                    </ChatSwitcherAction>
                </template>
            </ListBox>
        </MenuBody>
    </Popover>
</template>
