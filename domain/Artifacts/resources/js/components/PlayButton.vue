<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { useEventListener, useLocalStorage } from "@vueuse/core";
import { onUnmounted, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import { translate } from "@shared/translate";
import type { PlayAskData, PlayData, PlayFollowData } from "@generated/types/artifacts";
import PlayScreen from "./PlayScreen.vue";

/**
 * The Play button of an artifact: it plays the design over the whole window, and where that cannot be done it asks for
 * the still picture in full screen. The first press on a version in a browser says what Play can do. Another button may
 * press it. A link of the design may lead to another artifact, and Back returns from it. Once Play closes, the page
 * behind goes to the screen the first design was left on.
 */

// ----------[ Types ]----------

type Place = { play: PlayData; version: number; start: string };

// ----------[ Setup ]----------

const props = defineProps<{
    play: PlayData;
    version: number;
    position: number;
    finishedAt?: string | null;
}>();

const emit = defineEmits<{
    still: [];
}>();

// ----------[ State ]----------

const isWarning = ref(false);
const ticket = ref<string | null>(null);
const line = ref<string | null>(null);
const here = ref<Place | null>(null);
const trail = ref<Place[]>([]);
const notice = ref<string | null>(null);
const isAsking = ref(false);
let turn = 0;
let updates = 0;

const asking = useForm({
    version: 0,
});

const following = useForm({
    target: "",
});

// ----------[ Composables ]----------

const warned = useLocalStorage<string[]>("artifacts.play.warned", []);

// ----------[ Watchers ]----------

watch(
    () => props.finishedAt,
    () => {
        updates += 1;
        if (line.value !== null) start();
    },
);

watch(
    () => [props.play.askHref, props.version, props.position],
    () => {
        dropAnswers();
        line.value = null;
    },
);

// ----------[ Lifecycle ]----------

useEventListener("keydown", (event: KeyboardEvent) => {
    if (event.key === "Escape" && (line.value !== null || isAsking.value) && ticket.value === null) {
        dropAnswers();
        line.value = null;
    }
});

onUnmounted(dropAnswers);

// ----------[ Methods ]----------

function dropAnswers(): void {
    turn += 1;
    isAsking.value = false;
}

function close(): void {
    dropAnswers();
    ticket.value = null;
}

function press(): void {
    if (line.value !== null || isAsking.value) return;

    if (warned.value.includes(shownVersion())) return start();

    isWarning.value = true;
}

function accept(): void {
    isWarning.value = false;
    warned.value = [...warned.value.slice(-99), shownVersion()];
    start();
}

function shownVersion(): string {
    return `${props.play.askHref} ${props.version}`;
}

function openedScreen(): string {
    return props.play.screens[Math.max(0, props.position - 1)]?.name ?? "";
}

function start(): void {
    line.value = null;
    trail.value = [];
    ask({ play: props.play, version: props.version, start: openedScreen() }, (answer) => {
        line.value = answer.line;

        if (answer.ticket === null && answer.line === null) emit("still");
    });
}

function ask(place: Place, answered: (answer: PlayAskData) => void): void {
    const asked = turn;
    const before = updates;
    isAsking.value = true;
    asking.version = place.version;
    asking.post(place.play.askHref, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: (page) => {
            if (asked !== turn) return;

            isAsking.value = false;

            const answer = page.flash.play as PlayAskData;

            if (answer.line !== null && place.play.askHref === props.play.askHref && before !== updates) {
                return ask(place, answered);
            }

            if (answer.ticket !== null) enter(place, answer.ticket);

            answered(answer);
        },
        onError: () => {
            if (asked === turn) isAsking.value = false;
        },
    });
}

function enter(place: Place, given: string): void {
    here.value = place;
    notice.value = null;
    ticket.value = given;
}

function goTo(place: Place, left: Place[]): void {
    notice.value = null;
    ask(place, (answer) => {
        if (answer.ticket !== null) trail.value = left;
        else if (answer.line !== null) notice.value = translate("artifacts.frontend.play.link_preparing");
        else notice.value = translate("artifacts.frontend.play.no_artifact");
    });
}

function follow(target: string, from: string): void {
    const playing = here.value;

    if (playing === null) return;

    const [id, screen] = target.split("/");

    const asked = turn;
    following.target = id;
    following.post(playing.play.followHref, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: (page) => {
            if (asked !== turn) return;

            const answer = page.flash.follow as PlayFollowData;

            if (answer.play === null) {
                notice.value = translate("artifacts.frontend.play.no_artifact");

                return;
            }

            const first = answer.play.screens[0]?.name ?? "";
            const isKnown = answer.play.screens.some((link) => link.name === screen);
            const next = { play: answer.play, version: answer.version, start: isKnown ? screen : first };

            goTo(next, [...trail.value, { ...playing, start: from }]);
        },
    });
}

function back(): void {
    const previous = trail.value.at(-1);

    if (previous) goTo(previous, trail.value.slice(0, -1));
}

function ended(screen: string): void {
    showOnPage(trail.value[0]?.start ?? screen);
}

function showOnPage(screen: string): void {
    const found = props.play.screens.find((link) => link.name === screen);

    if (found && screen !== openedScreen()) {
        router.visit(found.href, { replace: true, preserveState: true, preserveScroll: true });
    }
}

// ----------[ Exports ]----------

defineExpose({
    press,
});
</script>

<template>
    <PrimaryButton
        size="small"
        :pending="line !== null || isAsking"
        :pending-label="line ?? undefined"
        data-play
        @click="press"
    >
        {{ translate("artifacts.frontend.play.button") }}
    </PrimaryButton>
    <PlayScreen
        v-if="here && ticket"
        :key="ticket"
        :door="here.play.doorAddress"
        :ticket="ticket"
        :screens="here.play.screens.map((link) => link.name)"
        :start="here.start"
        :can-return="trail.length > 0"
        :notice="notice"
        @screen="ended"
        @follow="follow"
        @back="back"
        @closing="dropAnswers"
        @close="close"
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
