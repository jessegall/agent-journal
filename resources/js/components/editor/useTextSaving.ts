import { router, useHttp } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";
import type { EditorAddressData, EditorTextData } from "@generated/types/core";
import { reloadProps } from "@shared/partialReloads";
import { useDelayedWork } from "@shared/useDelayedWork";

export type SavingState = "saved" | "unsaved" | "failed" | "changed";

interface TypedText {
    title: string;
    body: string;
}

const PAUSE = 1000;
const QUIETLY = { async: true, showProgress: false, preserveState: true, preserveScroll: true, only: ["text"] };

/**
 * Keeps what is typed in a text: saved a second after the last key, and at once when the page is left. A text somebody else
 * changed is taken over while nothing is typed here, and else both stay until one is chosen.
 */
export function useTextSaving(text: () => EditorTextData, address: () => EditorAddressData) {
    const title = ref(text().title);
    const body = ref(text().body);
    const state = ref<SavingState>("saved") as Ref<SavingState>;
    const isSaving = ref(false);
    const refusal = ref<string | null>(null);
    const sent = ref<TypedText>({ title: title.value, body: body.value });
    const leaving = useHttp<Record<string, string | number>>({});

    let version = text().textVersion;
    const saving = useDelayedWork(save, PAUSE);

    const isTyped = computed(() => title.value !== sent.value.title || body.value !== sent.value.body);

    watch([title, body], typed);
    watch([text, () => address().key], ([newest, key], [, shown]) => {
        if (key !== shown) takeOver();
        else follow(newest);
    });
    onMounted(() => window.addEventListener("beforeunload", warn));
    onBeforeUnmount(() => {
        window.removeEventListener("beforeunload", warn);
        leave();
    });

    /** Asks before the tab closes while the last words are not saved. */
    function warn(event: BeforeUnloadEvent): void {
        if (isTyped.value) event.preventDefault();
    }

    function typed(): void {
        if (!isTyped.value || state.value === "changed") return;

        state.value = "unsaved";
        saving.askFor();
    }

    function save(): void {
        saving.drop();

        const href = address().saveHref;

        const isIdle = isSaving.value || !isTyped.value;

        if (!href || isIdle) return;

        const given = typedText();

        isSaving.value = true;
        refusal.value = null;

        router.post(
            href,
            { ...valuesOf(given), textVersion: version },
            {
                ...QUIETLY,
                onSuccess: () => settle(given),
                onError: (errors) => {
                    settle(given);
                    refusal.value = Object.values(errors)[0] ?? null;
                },
                onHttpException: failed,
                onNetworkError: failed,
                onFinish: () => {
                    isSaving.value = false;

                    if (state.value === "unsaved") saving.askFor();
                },
            },
        );
    }

    /**
     * Whether the words were saved is read from the text itself: another window can use up the message that they were not.
     */
    function settle(given: TypedText): void {
        if (isSameText(text(), given)) {
            sent.value = given;
            version = text().textVersion;
            state.value = isTyped.value ? "unsaved" : "saved";

            return;
        }

        state.value = text().textVersion === version ? "failed" : "changed";
    }

    function failed(): false {
        state.value = "failed";

        return false;
    }

    function follow(newest: EditorTextData): void {
        if (isSaving.value || newest.textVersion === version) return;

        if (!isTyped.value) return takeOver();

        saving.drop();
        settle(typedText());
    }

    function takeOver(): void {
        saving.drop();

        title.value = text().title;
        body.value = text().body;
        sent.value = typedText();
        version = text().textVersion;
        state.value = "saved";
    }

    /** Keeps the words typed here; the others stay in the history. */
    function keepTyped(): void {
        const typed = typedText();

        saveAsVersions([typed]);
    }

    /** Takes the words of the other over; those typed here stay in the history. */
    function loadSaved(): void {
        const typed = typedText();

        reloadProps({
            only: ["text"],
            onSuccess: () => saveAsVersions([typed, { title: text().title, body: text().body }]),
        });
    }

    /** The words under the names they are saved with: the title of a skill is its name. */
    function valuesOf(words: TypedText): Record<string, string> {
        return { [text().titleName]: words.title, body: words.body };
    }

    function typedText(): TypedText {
        return { title: title.value, body: body.value };
    }

    function saveAsVersions([first, ...further]: TypedText[]): void {
        const href = address().saveHref;

        if (!href || !first) return takeOver();

        isSaving.value = true;

        router.post(
            href,
            { ...valuesOf(first), isNewRevision: true },
            {
                ...QUIETLY,
                onSuccess: () => saveAsVersions(further),
                onError: () => (state.value = "changed"),
                onHttpException: failed,
                onNetworkError: failed,
                onFinish: () => (isSaving.value = false),
            },
        );
    }

    function leave(): void {
        saving.drop();

        const href = address().saveHref;

        if (!href || !isTyped.value) return;

        const typed = typedText();

        if (state.value !== "changed") {
            leaving
                .transform(() => ({ ...valuesOf(typed), textVersion: version }))
                .post(href, {
                    onError: () => leaving.transform(() => ({ ...valuesOf(typed), isNewRevision: 1 })).post(href),
                });

            return;
        }

        const saved = { title: text().title, body: text().body };

        leaving
            .transform(() => ({ ...valuesOf(typed), isNewRevision: 1 }))
            .post(href, {
                onSuccess: () => leaving.transform(() => ({ ...valuesOf(saved), isNewRevision: 1 })).post(href),
            });
    }

    return { title, body, state, refusal, save, keepTyped, loadSaved };
}

/** The server trims both ends of a text, and keeps its title when a blank one is sent. */
function isSameText(stored: TypedText, given: TypedText): boolean {
    const isSameTitle = given.title.trim() === "" || stored.title.trim() === given.title.trim();

    return isSameTitle && stored.body.trim() === given.body.trim();
}
