import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, watch } from "vue";
import { isRevealed, onPurge, protectedViewGeneration, trackProtectedRead } from "@shared/protectedView";
import { liveGeneration } from "@shared/liveConnection";
import { useShellOverlays } from "@shared/shellOverlays";
import { sendPageAction, type PageActionOptions } from "@shared/pageActions";
import { newRequestId } from "@shared/requestId";
import { clearBrowserProblems } from "@shared/browserProblems";
import { change, help } from "@generated/routes/problems";
import type {
    ProblemAction,
    ProblemConsoleData,
    ProblemHelpData,
    ProblemListItemData,
    ProblemSummaryData,
    ProblemTransitionsData,
} from "@generated/types/problems";
import type { ViewerData } from "@shared/CoreTypes";
import type { ProblemHelpChoice, ProblemHistory, ProblemPicker, ProblemView } from "./problemTypes";

type Replies = {
    problemConsole?: ProblemConsoleData;
    problemHistory?: ProblemConsoleData;
    problemHelp?: ProblemHelpData;
    problemTransitions?: ProblemTransitionsData;
};

/**
 * How long Fixed or All clear replaces the pill's words.
 */
const PULSE_MS = 4000;

/**
 * How long a new problem's mark pings.
 */
const PING_MS = 900;

/**
 * Whether a read is a list Inertia's infinite scroll keeps in the page's props.
 */
function isScrolled(name: keyof Replies): name is "problemConsole" | "problemHistory" {
    return name === "problemConsole" || name === "problemHistory";
}

/**
 * The answer of a write whose flash nothing reads.
 */
function ignoreFlash(): void {}

/**
 * The owner's problems console: the shared summary, and the console, history, picker and changes read only while
 * shown, through the shell's live reads. A stale or foreign read is dropped, a sign-out forgets everything, and new
 * problems are announced once, in order.
 */
export function useProblems() {
    const page = usePage<Replies & { viewer: ViewerData; problemSummary?: ProblemSummaryData }>();
    const { isProblemsOpen: opened } = useShellOverlays();
    const summary = computed(() => {
        const candidate = page.props.problemSummary;

        if (page.props.viewer.type !== "owner" || candidate?.ownerId !== page.props.viewer.id) {
            return undefined;
        }

        return isRevealed("problemSummary") ? candidate : undefined;
    });
    const picking = shallowRef<ProblemListItemData>();
    const view = ref<ProblemView>({});
    const historyView = ref<ProblemHistory>();
    const pickerView = ref<ProblemPicker>({});
    const replies = shallowRef<Replies>({});
    const notice = ref("");
    const pulse = ref("");
    const ping = ref(false);
    const error = ref("");
    const busy = ref(false);
    const conversationUrl = ref("");
    const keys = new Map<string, string>();
    let generation = protectedViewGeneration.value;
    let transitionSequence: number | undefined;
    let cancel: (() => void) | undefined;
    // The newest read this console started; an answer to an older one is dropped.
    let latestRead = 0;
    let pulseTimer: ReturnType<typeof setTimeout> | undefined;
    let pingTimer: ReturnType<typeof setTimeout> | undefined;

    /**
     * Whether a read may show: the owner's summary is there and the read is still revealed in this tab.
     */
    function isShown(name: keyof Replies): boolean {
        return summary.value !== undefined && isRevealed(name);
    }

    function visible<Name extends keyof Replies>(name: Name): Replies[Name] | undefined {
        return isShown(name) ? replies.value[name] : undefined;
    }

    /**
     * A list Inertia's infinite scroll keeps in the page's props, shown only to the owner it was read for.
     */
    function scrolled(name: "problemConsole" | "problemHistory"): ProblemConsoleData | undefined {
        return isShown(name) ? page.props[name] : undefined;
    }

    const console = computed(() => scrolled("problemConsole"));
    const history = computed(() => scrolled("problemHistory"));
    const candidates = computed(() => visible("problemHelp"));

    function startPulse(label: string): void {
        pulse.value = label;
        clearTimeout(pulseTimer);
        pulseTimer = setTimeout(() => (pulse.value = ""), PULSE_MS);
    }

    function startPing(): void {
        ping.value = true;
        clearTimeout(pingTimer);
        pingTimer = setTimeout(() => (ping.value = false), PING_MS);
    }

    /**
     * Applies one page of changes in the order they were made: their labels are announced once, the last fix or the
     * last clear that leaves nothing open wins the pulse, a new problem pings, and a further page is read at once.
     */
    function recordTransitions(caught: ProblemTransitionsData): void {
        transitionSequence = caught.nextSequence;
        const labels = caught.entries.map((entry) => entry.label).filter((label) => label !== null);

        if (caught.hasRetentionGap) {
            labels.unshift("problems changed while you were away.");
        }

        if (labels.length) {
            notice.value = labels.join(". ");
        }

        const settled = caught.entries.findLast((entry) => entry.type === "fixed" || entry.type === "cleared");
        const remainsOpen = !!summary.value?.errors || !!summary.value?.warnings;
        const isAllClear = settled?.type === "cleared" && !remainsOpen;

        if (settled?.type === "fixed") {
            startPulse(`Fixed · ${settled.label}`);
        } else if (isAllClear) {
            startPulse("All clear");
        }

        if (caught.entries.some((entry) => entry.type === "new")) {
            startPing();
        }

        if (caught.hasMore) {
            queueMicrotask(refresh);
        }
    }

    /**
     * The query the shown reads ask with.
     */
    function query(after: number): Record<string, string | number | boolean> {
        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        return {
            problemSeverity: view.value.severity ?? "",
            historySection: historyView.value?.section ?? "",
            historyOlder: historyView.value?.older ?? false,
            historyZone: zone,
            helpQuery: pickerView.value.query ?? "",
            helpCursor: pickerView.value.cursor ?? "",
            transitionsAfter: after,
        };
    }

    function refresh(): void {
        const allowed = summary.value;

        if (!allowed || busy.value) {
            return;
        }

        transitionSequence ??= allowed.transitionSequence;
        const after = transitionSequence;
        const only: (keyof Replies)[] = [];

        if (opened.value) only.push("problemConsole");
        if (opened.value && historyView.value) only.push("problemHistory");
        if (picking.value) only.push("problemHelp");
        if (after < allowed.transitionSequence) only.push("problemTransitions");

        if (!only.length) {
            return;
        }

        cancel?.();
        latestRead += 1;
        const startedRead = latestRead;
        const requestedGeneration = generation;
        const owner = allowed.ownerId;
        let untrack: (() => void) | undefined;

        router.reload({
            only,
            reset: only.filter(isScrolled),
            async: true,
            preserveUrl: true,
            preserveErrors: true,
            data: query(after),
            onCancelToken: (token) => {
                cancel = token.cancel;
                untrack = trackProtectedRead(token);
            },
            onSuccess: (visit) => {
                const isCurrent = latestRead === startedRead && requestedGeneration === protectedViewGeneration.value;
                const reply = visit.props as Replies;

                if (
                    !isCurrent ||
                    page.props.viewer.id !== owner ||
                    !only.every((name) => reply[name] !== undefined)
                ) {
                    return;
                }

                replies.value = {
                    ...replies.value,
                    ...Object.fromEntries(only.map((name) => [name, reply[name]])),
                };

                if (reply.problemTransitions && only.includes("problemTransitions")) {
                    recordTransitions(reply.problemTransitions);
                }
            },
            onFinish: () => untrack?.(),
        });
    }

    function show(): void {
        opened.value = true;
    }

    function hide(): void {
        opened.value = false;
        closePicker();
        historyView.value = undefined;
        latestRead += 1;
        cancel?.();
    }

    /**
     * Forgets the answer a view showed and reads it again, for the choice just made.
     */
    function readAgain(reply: "problemConsole" | "problemHistory" | "problemHelp"): void {
        forget(reply);
        refresh();
    }

    /**
     * Drops what a view showed, from the page's props for a scrolled list.
     */
    function forget(reply: keyof Replies): void {
        if (isScrolled(reply)) {
            router.replaceProp(reply, undefined);

            return;
        }

        replies.value = { ...replies.value, [reply]: undefined };
    }

    function read(next: ProblemView): void {
        view.value = next;
        readAgain("problemConsole");
    }

    function readHistory(next: ProblemHistory | undefined): void {
        historyView.value = next;
        readAgain("problemHistory");
    }

    function readPicker(next: ProblemPicker): void {
        pickerView.value = next;
        readAgain("problemHelp");
    }

    function closePicker(): void {
        picking.value = undefined;
        error.value = "";
    }

    function pick(item: ProblemListItemData): void {
        picking.value = item;
        error.value = "";
        readPicker({});
    }

    /**
     * The options of one write: one request key per distinct write, kept until it is answered, so a retry after a
     * lost answer replays the same request.
     */
    function request(name: string, after: (flash: Record<string, unknown>) => void = ignoreFlash): PageActionOptions {
        const key = keys.get(name) ?? newRequestId();
        keys.set(name, key);
        busy.value = true;
        error.value = "";

        return {
            headers: { "Idempotency-Key": key },
            only: ["problemSummary"],
            // The controller's flash rides on the answered page, as keyedPost reads it, not among the page's props.
            onSuccess: (page) => {
                keys.delete(name);
                after(page.flash);
            },
            onError: (errors) => {
                keys.delete(name);
                error.value = Object.values(errors).join(" ");
            },
            onFinish: () => {
                busy.value = false;
                refresh();
            },
        };
    }

    function act(action: ProblemAction, problem?: ProblemListItemData): void {
        const target = problem && { id: problem.id, version: problem.version };
        sendPageAction(change(), { action, ...target }, request(JSON.stringify([action, target])));
    }


    function requestHelp(choice: ProblemHelpChoice, note: string): void {
        if (!picking.value) {
            return;
        }

        const { id, version } = picking.value;
        const input = { id, version, note, ...choice };
        sendPageAction(
            help(),
            input,
            request(JSON.stringify(input), (flash) => {
                conversationUrl.value =
                    typeof flash.problemConversationUrl === "string" ? flash.problemConversationUrl : "";
                closePicker();
            }),
        );
    }

    watch(
        protectedViewGeneration,
        (next) => {
            generation = next;
            cancel?.();
            latestRead += 1;
            replies.value = {};
            forget("problemConsole");
            forget("problemHistory");
            pulse.value = "";
            notice.value = "";
            ping.value = false;
        },
        { flush: "sync" },
    );

    const removePurger = onPurge(() => {
        clearBrowserProblems();
        hide();
        transitionSequence = undefined;
        conversationUrl.value = "";
        keys.clear();
    });

    watch([summary, opened, liveGeneration], () => refresh(), { immediate: true });

    onBeforeUnmount(() => {
        cancel?.();
        removePurger();
        clearTimeout(pulseTimer);
        clearTimeout(pingTimer);
    });

    /**
     * The filters a further page of a scrolled list is read under, so it continues the list on screen.
     */
    function scrollRequest(): { data: Record<string, string | number | boolean>; preserveErrors: boolean } {
        return { data: query(transitionSequence ?? 0), preserveErrors: true };
    }

    return {
        summary,
        scrollRequest,
        console,
        history,
        candidates,
        opened,
        picking,
        notice,
        pulse,
        ping,
        error,
        busy,
        conversationUrl,
        historyView,
        show,
        hide,
        read,
        readHistory,
        pick,
        closePicker,
        readPicker,
        act,
        requestHelp,
    };
}
