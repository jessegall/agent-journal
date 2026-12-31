<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useLocalStorage } from "@vueuse/core";
import { ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import { translate } from "@shared/translate";
import type { PlayAskData, PlayData } from "@generated/types/artifacts";
import PlayScreen from "./PlayScreen.vue";

/**
 * The Play button of an artifact: it plays the design over the whole window, and where that cannot be done it asks for
 * the still picture in full screen. The first press on a version in a browser says what Play can do.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    play: PlayData | null;
    version: number;
}>();

const emit = defineEmits<{
    still: [];
}>();

// ----------[ State ]----------

const isWarning = ref(false);
const ticket = ref<string | null>(null);
const line = ref<string | null>(null);

// ----------[ Composables ]----------

const warned = useLocalStorage<string[]>("artifacts.play.warned", []);

// ----------[ Methods ]----------

function press(): void {
    if (props.play === null) return emit("still");

    if (warned.value.includes(shownVersion())) return ask();

    isWarning.value = true;
}

function accept(): void {
    isWarning.value = false;
    warned.value = [...warned.value.slice(-99), shownVersion()];
    ask();
}

function shownVersion(): string {
    return `${props.play?.askHref} ${props.version}`;
}

function ask(): void {
    if (props.play === null) return;

    line.value = null;
    router.post(
        props.play.askHref,
        { version: props.version },
        { preserveState: true, preserveScroll: true, onSuccess: (page) => open(page.flash.play as PlayAskData) },
    );
}

function open(answer: PlayAskData): void {
    line.value = answer.line;
    ticket.value = answer.ticket;

    if (answer.ticket === null && answer.line === null) emit("still");
}
</script>

<template>
    <span v-if="line" class="ml-1 text-body text-text-3" role="status" data-play-line>{{ line }}</span>
    <IconButton
        icon="start"
        size="lg"
        round
        :label="translate('artifacts.frontend.play.button')"
        data-play
        @click="press"
    />
    <PlayScreen
        v-if="play && ticket"
        :door="play.doorAddress"
        :ticket="ticket"
        @close="ticket = null"
    />
    <AlertDialog
        :open="isWarning"
        :title="translate('artifacts.frontend.play.button')"
        :description="translate('artifacts.frontend.play.warning')"
        @close="isWarning = false"
    >
        <template #footer>
            <SecondaryButton @click="isWarning = false">
                {{ translate("artifacts.frontend.play.not_now") }}
            </SecondaryButton>
            <PrimaryButton data-play-start @click="accept">
                {{ translate("artifacts.frontend.play.start", { version }) }}
            </PrimaryButton>
        </template>
    </AlertDialog>
</template>
