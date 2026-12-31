<script setup lang="ts">
import { vAutoAnimate } from "@formkit/auto-animate/vue";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import { askedAdditions, isTakenOff } from "@shared/askedActions";
import { LIST_MOTION } from "@shared/listMotion";
import { useHostedActions } from "@shared/usePageActions";
import { translate } from "@shared/translate";
import ChatPin from "./ChatPin.vue";
import ChatPinList from "./ChatPinList.vue";
import NewLabel from "./NewLabel.vue";
import { isNewPin } from "./pinWords";
import type { ChatPinData } from "@generated/types/chat";

/**
 * What is pinned at the top of a chat, on one line, the one pinned last at the left. Each has room for a few words; what
 * does not fit goes behind a number that opens the list of all of them, and says how many of those are new. A new one is said aloud. For a moment after one
 * was closed the line takes no press, as the next one moves under the pointer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pins: ChatPinData[];
    chatKey: string;
}>();

const emit = defineEmits<{
    emptied: [];
}>();

const PIN_WIDTH = 300;
const NUMBER_WIDTH = 60;
const LIST_WIDTH = 380;
const REST_MILLISECONDS = 300;

// ----------[ State ]----------

const band = useTemplateRef<HTMLElement>("band");
const list = useTemplateRef<HTMLElement>("list");
const bandWidth = ref(0);
const isListOpen = ref(false);
const isResting = ref(false);
const arrivedKeys = ref<string[]>([]);
const announcement = ref("");
const observer = new ResizeObserver(measureBand);
let closedPosition: number | null = null;
let restTimer: number | undefined;

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const openPins = computed(() => props.pins.filter((pin) => !isTakenOff(pin.close)));
const pendingPins = computed(() => askedAdditions(`pins:${props.chatKey}`));
const shownPins = computed(() => openPins.value.slice(0, capacityFor(openPins.value.length)));
const hiddenPins = computed(() => openPins.value.slice(shownPins.value.length));
const hiddenCount = computed(() => hiddenPins.value.length);
const hiddenNewCount = computed(() => hiddenPins.value.filter(isNewPin).length);
const newCountLabel = computed(() => translate("chat.frontend.pins.new_count", { count: hiddenNewCount.value }));
const hasNumber = computed(() => hiddenCount.value > 0 || isListOpen.value);

const numberLabel = computed(() => {
    if (hiddenCount.value === 0) return translate("chat.frontend.pins.label");

    const more = translate("chat.frontend.pins.more", { count: hiddenCount.value });

    return hiddenNewCount.value > 0 ? `${more}, ${newCountLabel.value}` : more;
});

// ----------[ Watchers ]----------

watch(() => [props.chatKey, openPins.value] as const, takeChange, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (band.value) observer.observe(band.value);

    measureBand();
});

onBeforeUnmount(() => {
    observer.disconnect();
    window.clearTimeout(restTimer);
});

// ----------[ Methods ]----------

function measureBand(): void {
    bandWidth.value = band.value?.clientWidth ?? 0;
}

function capacityFor(count: number): number {
    if (count * PIN_WIDTH <= bandWidth.value) return count;

    return Math.max(1, Math.floor((bandWidth.value - NUMBER_WIDTH) / PIN_WIDTH));
}

function takeChange(
    [chatKey, pins]: readonly [string, ChatPinData[]],
    [chatKeyBefore, pinsBefore]: readonly [string, ChatPinData[]],
): void {
    if (pins.length === 0 || chatKey !== chatKeyBefore) isListOpen.value = false;

    if (chatKey !== chatKeyBefore) {
        arrivedKeys.value = [];
        closedPosition = null;

        return;
    }

    if (closedPosition !== null && pins.length < pinsBefore.length) return settleAfterClose(closedPosition);

    showArrivals(pins, pinsBefore);
}

function showArrivals(pins: ChatPinData[], pinsBefore: ChatPinData[]): void {
    const pinnedBefore = new Set(pinsBefore.map(momentOf));
    const arrived = pins.filter((pin) => !pinnedBefore.has(momentOf(pin)));

    if (arrived.length === 0) return;

    arrivedKeys.value = arrived.map((pin) => pin.key);
    announcement.value = translate("chat.frontend.pins.pinned", { text: arrived[0].text });
}

function momentOf(pin: ChatPinData): string {
    return `${pin.key}/${pin.pinnedAt}`;
}

function close(pin: ChatPinData, position: number): void {
    if (pin.close === null) return;

    closedPosition = position;
    choose(pin.close);
}

function settleAfterClose(position: number): void {
    closedPosition = null;
    isResting.value = true;
    window.clearTimeout(restTimer);
    restTimer = window.setTimeout(() => (isResting.value = false), REST_MILLISECONDS);

    void nextTick(() => {
        const place = isListOpen.value ? list.value : band.value;
        const crosses = place?.querySelectorAll<HTMLElement>("[data-pin-close]") ?? [];
        const next = crosses[Math.min(position, crosses.length - 1)];

        if (next) next.focus({ preventScroll: true });
        else emit("emptied");
    });
}
</script>

<template>
    <div ref="band" v-auto-animate="LIST_MOTION" class="flex-none">
        <template v-if="openPins.length > 0 || pendingPins.length > 0">
            <section
                v-auto-animate="LIST_MOTION"
                class="flex h-7 border-b border-line bg-bg-2 text-small text-text pointer-coarse:h-9"
                :class="{ 'pointer-events-none': isResting }"
                :aria-label="translate('chat.frontend.pins.label')"
                data-chat-pins
            >
                <template v-for="(pin, position) in shownPins" :key="pin.key">
                    <ChatPin :pin="pin" :has-arrived="arrivedKeys.includes(pin.key)" @close="close(pin, position)" />
                </template>
                <template v-for="pending in pendingPins" :key="pending.text">
                    <span
                        class="flex min-w-0 max-w-60 items-center gap-1.5 border-r border-line px-3 text-text-3"
                        aria-busy="true"
                        data-pin-pending
                    >
                        <Icon name="pin" :size="12" class="flex-none" />
                        <span class="truncate">{{ pending.text }}</span>
                    </span>
                </template>
                <template v-if="hasNumber">
                    <Popover
                        v-model:open="isListOpen"
                        :label="translate('chat.frontend.pins.label')"
                        :width="LIST_WIDTH"
                        align="right"
                        sheet-on-phone
                    >
                        <template #trigger="{ open, toggle }">
                            <BaseButton
                                class="flex flex-none items-center gap-1 border-l border-line px-3 text-text-2 tabular-nums hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text"
                                :aria-label="numberLabel"
                                aria-haspopup="dialog"
                                :aria-expanded="open"
                                data-pins-number
                                @click="toggle"
                            >
                                <template v-if="hiddenNewCount > 0">
                                    <NewLabel>{{ newCountLabel }}</NewLabel>
                                </template>
                                <template v-else-if="hiddenCount > 0">
                                    <span>+{{ hiddenCount }}</span>
                                </template>
                                <Icon name="chevron-down" :size="12" />
                            </BaseButton>
                        </template>
                        <div ref="list">
                            <ChatPinList :pins="openPins" @open="isListOpen = false" @close="close" />
                        </div>
                    </Popover>
                </template>
            </section>
        </template>
        <p class="sr-only" role="status">{{ announcement }}</p>
    </div>
</template>
