import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";
import { translate } from "@shared/translate";

/** What the page says of a link that is open, without anything that opens it. */
export type SharedLinkShown = {
    version?: number;
    origin: string;
    endsAt: string | null;
    sharedBy?: string;
    asksPassword: boolean;
    isTemporary?: boolean;
    isPaused?: boolean;
};

export type EndStatus = "idle" | "ending" | "unconfirmed" | "ended" | "changed" | "signed_out";

const FIRST_PAUSE = 1_000;
const LONGEST_PAUSE = 30_000;
const SIGNED_OUT = [401, 403, 419];

/**
 * Ends the link the page shows, and sends the same end again until the journal confirms it. It stops once the person is
 * signed out or the sharing changed meanwhile, and says which. While an end is not confirmed, leaving the page asks first.
 */
export function useEndLink(
    href: () => string,
    generation: () => number,
    hasLink: () => boolean,
    asked: { answer: string; body?: Record<string, string> },
): { status: Ref<EndStatus>; end: () => void } {
    const status = ref<EndStatus>("idle");
    let target = 0;
    let pause = FIRST_PAUSE;
    let timer: number | undefined;
    let isSending = false;
    let stopAsking: (() => void) | undefined;

    function end(): void {
        target = generation();
        pause = FIRST_PAUSE;
        status.value = "ending";
        send();
    }

    function send(): void {
        window.clearTimeout(timer);

        if (isSending || target === 0) return;

        isSending = true;

        router.post(
            href(),
            { ...asked.body, generation: target },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: take,
                onError: () => settle("changed"),
                onHttpException: (response) => {
                    if (SIGNED_OUT.includes(response.status)) settle("signed_out");
                    else again();

                    return false;
                },
                onNetworkError: () => {
                    again();

                    return false;
                },
                onFinish: () => (isSending = false),
            },
        );
    }

    /** Reads the answer from the page this very request brought, which no later reload replaces. */
    function take(page: { flash: Record<string, unknown> }): void {
        const answer = page.flash[asked.answer] as { isEnded: boolean } | undefined;

        if (answer === undefined) again();
        else settle(answer.isEnded ? "ended" : "changed");
    }

    function again(): void {
        if (target === 0) return;

        status.value = "unconfirmed";
        timer = window.setTimeout(send, pause);
        pause = Math.min(pause * 2, LONGEST_PAUSE);
    }

    function settle(outcome: EndStatus): void {
        window.clearTimeout(timer);
        target = 0;
        status.value = outcome;
    }

    function sendNow(): void {
        if (status.value === "unconfirmed") send();
    }

    /** A newer link than the one being ended is not this end's business. */
    watch(generation, (current) => {
        if (target > 0 && current > target) settle(hasLink() ? "changed" : "ended");
        else if (target === 0 && hasLink()) status.value = "idle";
    });

    /** Leaving stops the retries, so the person decides that knowingly. */
    function askBeforeLeaving(event: BeforeUnloadEvent): void {
        if (status.value === "unconfirmed") event.preventDefault();
    }

    onMounted(() => {
        window.addEventListener("online", sendNow);
        window.addEventListener("beforeunload", askBeforeLeaving);
        stopAsking = router.on("before", (event) => {
            const { method, url, prefetch } = event.detail.visit;
            const isLeaving = method === "get" && !prefetch && url.pathname !== window.location.pathname;

            if (status.value !== "unconfirmed" || !isLeaving) return;

            return window.confirm(translate("core.frontend.share.link.leave_unconfirmed"));
        });
    });

    onBeforeUnmount(() => {
        window.removeEventListener("online", sendNow);
        window.removeEventListener("beforeunload", askBeforeLeaving);
        stopAsking?.();
        window.clearTimeout(timer);
        target = 0;
    });

    return { status, end };
}
