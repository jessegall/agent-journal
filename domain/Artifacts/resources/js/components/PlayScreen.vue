<script setup lang="ts">
import { useEventListener, useTimeoutFn } from "@vueuse/core";
import { onMounted, onUnmounted, ref, useId, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * A playing design over the whole window: the door's page in a frame, under a way out that the design cannot reach.
 * From the frame only four messages count: the door opened, the screen is closed, the name of a screen the design has
 * that it went to, and the artifact a link names. That one counts only just after a press, and not often. It starts at the screen it is given. Back and Forward go through the screens seen. The screen
 * it ends on is given once, as it closes, so a design makes the page underneath ask for nothing while it plays. That
 * page takes no press and no key.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    door: string;
    ticket: string;
    screens: string[];
    start: string;
    canReturn?: boolean;
    notice?: string | null;
}>();

const emit = defineEmits<{
    close: [];
    screen: [name: string];
    follow: [target: string, from: string];
    back: [];
    closing: [];
}>();

const SCREEN = "screen:";
const ARTIFACT = /^artifact:([0-9A-Za-z]{26}(?:\/[A-Za-z0-9][A-Za-z0-9_-]{0,99})?)$/;
const FOLLOW_MS = 5000;
const LINGER_MS = 600;
const ANSWER_MS = 8000;
const SEEN_LIMIT = 100;
const PAGE = document.getElementById("app");

// ----------[ State ]----------

const isClosing = ref(false);
const isOpened = ref(false);
const isUnanswered = ref(false);
const seen = ref<string[]>([props.start]);
const at = ref(0);
const isPlaced = ref(false);
const followedAt = ref(-FOLLOW_MS);
let opener: Element | null = null;
let wasInert = false;
const form = useTemplateRef<HTMLFormElement>("form");
const frame = useTemplateRef<HTMLIFrameElement>("frame");

// ----------[ Composables ]----------

const name = useId();
const linger = useTimeoutFn(leave, LINGER_MS, { immediate: false });
const answer = useTimeoutFn(() => (isUnanswered.value = !isOpened.value), ANSWER_MS);

// ----------[ Lifecycle ]----------

useEventListener("keydown", hearKey, { capture: true });
useEventListener("message", receive);

onMounted(() => {
    opener = document.activeElement;
    wasInert = PAGE?.hasAttribute("inert") ?? false;
    PAGE?.toggleAttribute("inert", true);
    form.value?.submit();
    frame.value?.focus();
});

onUnmounted(() => {
    silence();
    PAGE?.toggleAttribute("inert", wasInert);

    if (opener instanceof HTMLElement) opener.focus();
});

// ----------[ Methods ]----------

function hearKey(event: KeyboardEvent): void {
    event.stopImmediatePropagation();

    if (isClosing.value) return event.preventDefault();

    if (event.key === "Escape") leave();
}

function receive(event: MessageEvent): void {
    const isOfDoor = event.source === frame.value?.contentWindow && event.origin === new URL(props.door).origin;

    if (!isOfDoor) return;

    if (event.data === "open") opened();

    if (event.data === "closed") closeByWord();

    if (typeof event.data !== "string") return;

    if (event.data.startsWith(SCREEN)) arrive(event.data.slice(SCREEN.length));

    const linked = ARTIFACT.exec(event.data)?.[1];

    if (linked) follow(linked);
}

function follow(target: string): void {
    const isPressed = navigator.userActivation?.isActive === true;

    if (isClosing.value || !isPressed || performance.now() - followedAt.value < FOLLOW_MS) return;

    followedAt.value = performance.now();
    emit("follow", target, seen.value[at.value]);
}

function arrive(screen: string): void {
    if (isClosing.value || !props.screens.includes(screen)) return;
    if (!isPlaced.value) return place(screen);
    if (screen === seen.value[at.value]) return;

    seen.value = [...seen.value.slice(0, at.value + 1), screen].slice(-SEEN_LIMIT);
    at.value = seen.value.length - 1;
}

function place(screen: string): void {
    isPlaced.value = true;

    if (screen !== props.start) show(props.start);
}

function go(step: number): void {
    if (at.value + step < 0) return emit("back");

    at.value += step;
    show(seen.value[at.value]);
}

function leave(): void {
    emit("screen", seen.value[at.value]);
    emit("close");
}

function show(screen: string): void {
    frame.value?.contentWindow?.postMessage(`${SCREEN}${screen}`, new URL(props.door).origin);
}

function opened(): void {
    isOpened.value = true;
    isUnanswered.value = false;
    answer.stop();
}

function closeByWord(): void {
    if (isClosing.value) return;

    isClosing.value = true;
    emit("closing");
    silence();
    linger.start();
}

function silence(): void {
    window.speechSynthesis?.cancel();
}
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-(--z-dialog) flex flex-col bg-bg" data-play-screen data-holds-escape>
            <template v-if="!isClosing">
                <iframe
                    ref="frame"
                    :name="name"
                    :aria-label="translate('artifacts.frontend.play.button')"
                    sandbox="allow-scripts allow-same-origin allow-forms"
                    class="block min-h-0 w-full flex-1"
                    data-play-frame
                />
            </template>
            <template v-if="notice">
                <p
                    class="absolute top-3 left-1/2 m-0 -translate-x-1/2 rounded-full border border-border-1 bg-bg px-3 py-1 text-body text-text"
                    role="status"
                    data-play-notice
                >
                    {{ notice }}
                </p>
            </template>
            <template v-if="isUnanswered">
                <p class="absolute inset-0 grid place-items-center bg-bg text-body text-text-3" role="alert">
                    {{ translate("core.frontend.dialog.reading.failed") }}
                </p>
            </template>
            <div
                class="absolute right-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] flex items-center rounded-full border border-border-1 bg-bg px-1.5 py-1"
            >
                <template v-if="seen.length > 1 || canReturn">
                    <IconButton
                        icon="back"
                        size="sm"
                        :disabled="at === 0 && !canReturn"
                        :label="translate('artifacts.frontend.play.back')"
                        :title="translate('artifacts.frontend.play.back')"
                        data-play-back
                        @click="go(-1)"
                    />
                    <IconButton
                        icon="arrow"
                        size="sm"
                        :disabled="at === seen.length - 1"
                        :label="translate('artifacts.frontend.play.forward')"
                        :title="translate('artifacts.frontend.play.forward')"
                        data-play-forward
                        @click="go(1)"
                    />
                </template>
                <IconButton
                    icon="close"
                    size="sm"
                    :label="translate('artifacts.frontend.play.close')"
                    :title="translate('artifacts.frontend.play.close')"
                    data-play-close
                    @click="leave"
                />
            </div>
        </div>
        <form ref="form" method="post" :action="door" :target="name" hidden data-play-form>
            <input type="hidden" name="ticket" :value="ticket" />
        </form>
    </Teleport>
</template>
