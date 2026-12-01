import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, watch } from "vue";
import { isRevealed, onPurge, protectedViewGeneration, trackProtectedRead } from "@/composables/protectedView";
import { liveGeneration } from "@/composables/useLiveConnection";
import { appliedReadGeneration } from "@/composables/usePageChanges";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { sendPageAction, type PageActionOptions } from "@/library/pageActions";
import { newRequestId } from "@/library/requestId";
import { change, help, settings } from "@/routes/problems";
import type {
    ProblemAction,
    ProblemConsoleData,
    ProblemHelpData,
    ProblemRowData,
    ProblemSummaryData,
    ProblemTransitionsData,
    ViewerData,
} from "@/types/generated";
import type { ProblemHelpChoice, ProblemHistory, ProblemPicker, ProblemView } from "./problemTypes";

type Answers = {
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
 * The answer of a write whose flash nothing reads.
 */
function ignoreFlash(): void {}

/**
 * The owner's Problems console: the shared summary, and the console, history, picker and changes read only while
 * shown, through the shell's live reads. A stale or foreign read is dropped, a sign-out forgets everything, and new
 * problems are announced once, in order.
 */
export function useProblems() {
    const page = usePage<Answers & { viewer: ViewerData; problemSummary?: ProblemSummaryData }>();
    const { isProblemsOpen: opened } = useShellOverlays();
    const summary = computed(() => {
        const candidate = page.props.problemSummary;

        if (page.props.viewer.type !== "owner" || candidate?.ownerId !== page.props.viewer.id) {
            return undefined;
        }

        return isRevealed("problemSummary") ? candidate : undefined;
    });
    const picking = shallowRef<ProblemRowData>();
    const view = ref<ProblemView>({});
    const historyView = ref<ProblemHistory>();
    const pickerView = ref<ProblemPicker>({});
    const answers = shallowRef<Answers>({});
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
    let latestReadKey = "";
    let pulseTimer: ReturnType<typeof setTimeout> | undefined;
    let pingTimer: ReturnType<typeof setTimeout> | undefined;

    function visible<Name extends keyof Answers>(name: Name): Answers[Name] | undefined {
        return summary.value && isRevealed(name) ? answers.value[name] : undefined;
    }

    const console = computed(() => visible("problemConsole"));
    const history = computed(() => visible("problemHistory"));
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
        const labels = caught.entries.map((entry) => entry.label).filter(Boolean);

        if (caught.hasRetentionGap) {
            labels.unshift("Problems changed while you were away.");
        }

        if (labels.length) {
            notice.value = labels.join(". ");
        }

        const settled = caught.entries.findLast((entry) => entry.type === "fixed" || entry.type === "cleared");
        const isAllClear = settled?.type === "cleared" && !summary.value?.errors && !summary.value?.warnings;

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
     * The query the shown reads ask with, each under the same read key the answer is matched by.
     */
    function query(readKey: string, after: number): Record<string, string | number | boolean> {
        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        return {
            problemReadKey: readKey,
            problemSeverity: view.value.severity ?? "",
            problemCursor: view.value.cursor ?? "",
            historyReadKey: readKey,
            historySection: historyView.value?.section ?? "",
            historyOlder: historyView.value?.older ?? false,
            historyCursor: historyView.value?.cursor ?? "",
            historyZone: zone,
            helpReadKey: readKey,
            helpQuery: pickerView.value.query ?? "",
            helpCursor: pickerView.value.cursor ?? "",
            helpChooseStart: pickerView.value.chooseStart ?? false,
            transitionsReadKey: readKey,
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
        const only: (keyof Answers)[] = [];

        if (opened.value) only.push("problemConsole");
        if (opened.value && historyView.value) only.push("problemHistory");
        if (picking.value) only.push("problemHelp");
        if (after < allowed.transitionSequence) only.push("problemTransitions");

        if (!only.length) {
            return;
        }

        cancel?.();
        const readKey = newRequestId();
        latestReadKey = readKey;
        const requestedGeneration = generation;
        const owner = allowed.ownerId;
        let untrack: (() => void) | undefined;

        router.reload({
            only,
            async: true,
            preserveUrl: true,
            preserveErrors: true,
            data: query(readKey, after),
            onCancelToken: (token) => {
                cancel = token.cancel;
                untrack = trackProtectedRead(token);
            },
            onSuccess: (visit) => {
                const isCurrent = latestReadKey === readKey && requestedGeneration === protectedViewGeneration.value;
                const reply = visit.props as Answers;

                if (
                    !isCurrent ||
                    page.props.viewer.id !== owner ||
                    !only.every((name) => reply[name]?.readKey === readKey)
                ) {
                    return;
                }

                answers.value = {
                    ...answers.value,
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
        latestReadKey = "";
        cancel?.();
    }

    /**
     * Forgets the answer a view showed and reads it again, for the choice just made.
     */
    function readAgain(answer: "problemConsole" | "problemHistory" | "problemHelp"): void {
        answers.value = { ...answers.value, [answer]: undefined };
        refresh();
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

    function pick(row: ProblemRowData): void {
        picking.value = row;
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

    function act(action: ProblemAction, problem?: ProblemRowData): void {
        const target = problem && { id: problem.id, version: problem.version };
        sendPageAction(change(), { action, ...target }, request(JSON.stringify([action, target])));
    }

    function setAuto(enabled: boolean): void {
        if (!summary.value) {
            return;
        }

        const revision = summary.value.settingsRevision;
        sendPageAction(settings(), { enabled, revision }, request(JSON.stringify([enabled, revision])));
    }

    function ask(choice: ProblemHelpChoice, note: string): void {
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
            latestReadKey = "";
            answers.value = {};
            pulse.value = "";
            notice.value = "";
            ping.value = false;
        },
        { flush: "sync" },
    );

    const removePurger = onPurge(() => {
        hide();
        transitionSequence = undefined;
        conversationUrl.value = "";
        keys.clear();
    });

    watch([summary, opened, liveGeneration, appliedReadGeneration], () => refresh(), { immediate: true });

    onBeforeUnmount(() => {
        cancel?.();
        removePurger();
        clearTimeout(pulseTimer);
        clearTimeout(pingTimer);
    });

    return {
        summary,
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
        setAuto,
        ask,
    };
}
