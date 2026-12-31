<script setup lang="ts">
import { useEventListener, useTimeoutFn } from "@vueuse/core";
import { onMounted, onUnmounted, ref, useId, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * A playing design over the whole window: the door's page in a frame, under a way out that the design cannot reach.
 * From the frame only two words count: the door opened, and the screen is closed. The page underneath takes
 * no press and no key.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    door: string;
    ticket: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

const LINGER_MS = 600;
const ANSWER_MS = 8000;
const OPENER = document.activeElement;
const PAGE = document.getElementById("app");
const WAS_INERT = PAGE?.hasAttribute("inert") ?? false;

// ----------[ State ]----------

const isClosing = ref(false);
const isOpened = ref(false);
const isUnanswered = ref(false);
const form = useTemplateRef<HTMLFormElement>("form");
const frame = useTemplateRef<HTMLIFrameElement>("frame");

// ----------[ Composables ]----------

const name = useId();
const linger = useTimeoutFn(() => emit("close"), LINGER_MS, { immediate: false });
const answer = useTimeoutFn(() => (isUnanswered.value = !isOpened.value), ANSWER_MS);

// ----------[ Lifecycle ]----------

useEventListener("keydown", hearKey, { capture: true });
useEventListener("message", hear);

onMounted(() => {
    PAGE?.toggleAttribute("inert", true);
    form.value?.submit();
    frame.value?.focus();
});

onUnmounted(() => {
    silence();
    PAGE?.toggleAttribute("inert", WAS_INERT);

    if (OPENER instanceof HTMLElement) OPENER.focus();
});

// ----------[ Methods ]----------

function hearKey(event: KeyboardEvent): void {
    event.stopImmediatePropagation();

    if (isClosing.value) return event.preventDefault();

    if (event.key === "Escape") emit("close");
}

function hear(event: MessageEvent): void {
    const isOfDoor = event.source === frame.value?.contentWindow && event.origin === new URL(props.door).origin;

    if (!isOfDoor) return;

    if (event.data === "open") opened();

    if (event.data === "closed") closeByWord();
}

function opened(): void {
    isOpened.value = true;
    isUnanswered.value = false;
    answer.stop();
}

function closeByWord(): void {
    if (isClosing.value) return;

    isClosing.value = true;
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
            <template v-if="isUnanswered">
                <p class="absolute inset-0 grid place-items-center bg-bg text-body text-text-3" role="alert">
                    {{ translate("core.frontend.dialog.reading.failed") }}
                </p>
            </template>
            <div
                class="absolute right-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] flex items-center rounded-full border border-border-1 bg-bg px-1.5 py-1"
            >
                <IconButton
                    icon="close"
                    size="sm"
                    :label="translate('artifacts.frontend.play.close')"
                    :title="translate('artifacts.frontend.play.close')"
                    data-play-close
                    @click="emit('close')"
                />
            </div>
        </div>
        <form ref="form" method="post" :action="door" :target="name" hidden data-play-form>
            <input type="hidden" name="ticket" :value="ticket" />
        </form>
    </Teleport>
</template>
