import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { rightOfTabs } from "../components/open/windowPositions";
import { useOpenChatReads } from "./useOpenChatReads";
import { useOpenChats } from "./useOpenChats";
import { useShownChat } from "./useShownChat";

/** The height the page keeps free at its bottom, so a minimised chat covers nothing on a phone. */
const TABS_HEIGHT = "--open-chats-height";
const PHONE_TABS_HEIGHT = "68px";

/**
 * How the open chats stand over the page: which show as windows, in which order, and which as tabs at the bottom. On the
 * page of a chat, or beside a panel that shows it, its window steps aside. A phone shows one chat at a time.
 */
export function useChatWindows() {
    const { windows, panelKey, justOpened, minimise, close } = useOpenChats();
    const shownChat = useShownChat();
    const isPhone = useMediaMatch(PHONE_WIDTH);
    const isMounted = ref(false);

    const isElsewhere = (key: string): boolean => key === shownChat.value || key === panelKey.value;
    const others = computed(() => (isMounted.value ? windows.value.filter(({ key }) => !isElsewhere(key)) : []));
    const standing = computed(() => others.value.filter(({ isMinimised }) => !isMinimised));

    const byLevel = computed(() =>
        standing.value.toSorted((one, other) => one.level - other.level).map(({ key }) => key),
    );

    const frontKey = computed(() => byLevel.value.at(-1));

    const shown = computed(() =>
        isPhone.value ? standing.value.filter(({ key }) => key === frontKey.value) : standing.value,
    );

    const shownKeys = computed(() => shown.value.map(({ key }) => key));
    const awayKeys = computed(() => others.value.map(({ key }) => key).filter((key) => !shownKeys.value.includes(key)));
    const tabKeys = computed(() => (isPhone.value && shown.value.length > 0 ? [] : awayKeys.value));

    const tabsRight = computed(() => {
        const positions = shown.value.map(({ position }) => position);

        return rightOfTabs(tabKeys.value.length, positions);
    });

    const { chats, conversations } = useOpenChatReads({
        chatKeys: () => (isMounted.value ? windows.value.map(({ key }) => key) : []),
        conversationKeys: () => [...shownKeys.value, ...panelKeys()],
        onGone: close,
    });

    watch(() => isPhone.value && tabKeys.value.length > 0, keepHeightFree);

    // A phone shows one, so the chat opened last takes over from the one before it.
    watch([isPhone, byLevel], ([isOnPhone, keys]) => isOnPhone && keys.slice(0, -1).forEach((key) => minimise(key)));

    // A chat opened on its own page shows on the next one, where it does not take the focus from what the viewer does.
    watch([justOpened, shownChat], ([opened, shownKey]) => opened !== null && opened === shownKey && forgetOpened());

    onMounted(() => (isMounted.value = true));
    onBeforeUnmount(() => keepHeightFree(false));

    function panelKeys(): string[] {
        return isMounted.value && panelKey.value !== null ? [panelKey.value] : [];
    }

    function keepHeightFree(isNeeded: boolean): void {
        const { style } = document.documentElement;

        if (isNeeded) style.setProperty(TABS_HEIGHT, PHONE_TABS_HEIGHT);
        else style.removeProperty(TABS_HEIGHT);
    }

    function forgetOpened(): void {
        justOpened.value = null;
    }

    return { isPhone, shown, byLevel, frontKey, tabKeys, tabsRight, chats, conversations, forgetOpened };
}
