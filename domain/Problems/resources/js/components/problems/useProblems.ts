import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, watch } from "vue";
import { isRevealed, onPurge, protectedViewGeneration, trackProtectedRead } from "@shared/protectedView";
import { liveGeneration } from "@shared/liveConnection";
import { useShellOverlays } from "@shared/shellOverlays";
import type { PageActionRoute } from "@shared/pageActions";
import { useKeyedForm } from "@shared/keyedPost";
import type { RequestPayload } from "@inertiajs/core";
import { clearBrowserProblems } from "@shared/browserProblems";
import { change, help } from "@generated/routes/problems";
import type {
    ProblemAction,
    ProblemConsoleData,
    ProblemHelpData,
    ProblemListItemData,
    ProblemSummaryData,
    ProblemTransitionData,
    ProblemTransitionsData,
} from "@generated/types/problems";
import { drain, endRun, replayRun, type ReplayBatch, type ReplayOps, type ReplayRun } from "@shared/replayDrain";
import type { ViewerData } from "@shared/CoreTypes";
import type { ProblemHelpChoice, ProblemHistory, ProblemPicker, ProblemView } from "./problemTypes";

type Replies = {
    problemConsole?: ProblemConsoleData;
    problemHistory?: ProblemConsoleData;
    problemHelp?: ProblemHelpData;
};

type TransitionRun = ReplayRun<ProblemTransitionData, ProblemTransitionData[]>;

type TransitionOps = ReplayOps<ProblemTransitionData, ProblemTransitionData[], ProblemTransitionData[]>;

/**
 * How long Fixed or All clear replaces the pill's words.
 */
const PULSE_MS = 4000;

/**
 * How long a new problem's mark pings.
 */
const PING_MS = 900;

/**
 * The local day of the browser's zone, the partition the Today and Earlier groups are read under.
 */
function localDay(zone: string, now: Date = new Date()): string {
    const dayFormat = { timeZone: zone, year: "numeric", month: "2-digit", day: "2-digit" } as const;
    const format = new Intl.DateTimeFormat("en-CA", dayFormat);

    return format.format(now);
}

/**
 * How long until the next local midnight, when the pinned day of an open group moves on.
 */
function untilMidnight(now: Date = new Date()): number {
    const midnight = new Date(now);
    midnight.setHours(24, 0, 0, 0);

    return midnight.getTime() - now.getTime();
}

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
    const writer = useKeyedForm();
    const refusal = ref("");
    const error = computed(() => writer.form.errors.command ?? refusal.value);
    const busy = writer.busy;
    const handoffUrl = ref("");
    let generation = protectedViewGeneration.value;
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const historyDay = ref(localDay(zone));
    let transitionRun: TransitionRun | undefined;
    let midnightTimer: ReturnType<typeof setTimeout> | undefined;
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
     * Announces one drain's changes in the order they were made: each label once, so two changes that leave the
     * count as it was still give two announcements; the last fix or the last clear that leaves nothing open wins the
     * pulse, and a new problem pings.
     */
    function announce(entries: ProblemTransitionData[]): void {
        const labels = entries.map((entry) => entry.label).filter((label) => label !== null);

        if (labels.length) {
            notice.value = labels.join(". ");
        }

        const settled = entries.findLast((entry) => entry.type === "fixed" || entry.type === "cleared");
        const remainsOpen = !!summary.value?.errors || !!summary.value?.warnings;
        const isAllClear = settled?.type === "cleared" && !remainsOpen;

        if (settled?.type === "fixed") {
            startPulse(`Fixed · ${settled.label}`);
        } else if (isAllClear) {
            startPulse("All clear");
        }

        if (entries.some((entry) => entry.type === "new")) {
            startPing();
        }
    }

    /**
     * One batch of the owner's changes after the cursor, kept to the bound the drain pinned from the summary when it
     * began; a retention gap asks for a reseed.
     */
    function readTransitions(cursor: string, upper: string): Promise<ReplayBatch<ProblemTransitionData>> {
        let readFinished: (() => void) | undefined;

        return new Promise((resolve, refuse) => {
            router.reload({
                only: ["problemTransitions"],
                async: true,
                preserveUrl: true,
                preserveErrors: true,
                data: { transitionsAfter: Number(cursor) },
                onCancelToken: (token) => (readFinished = trackProtectedRead(token)),
                onSuccess: (visit) => {
                    const caught = (visit.props as Replies & { problemTransitions?: ProblemTransitionsData })
                        .problemTransitions;

                    if (!caught) {
                        refuse(new Error("The problem changes were not answered."));

                        return;
                    }

                    resolve(transitionBatch(caught, upper));
                },
                onError: () => refuse(new Error("The problem changes could not be read.")),
                onCancel: () => refuse(new Error("The problem changes read was cancelled.")),
                onFinish: () => readFinished?.(),
            });
        });
    }

    function transitionBatch(caught: ProblemTransitionsData, upper: string): ReplayBatch<ProblemTransitionData> {
        if (caught.hasRetentionGap) {
            return { reset: true };
        }

        const bound = Number(upper);
        const next = Math.min(caught.nextSequence, bound);
        const changes = caught.entries.filter((entry) => entry.sequence <= bound);

        return { reset: false, changes, next: String(next), more: caught.hasMore && next < bound, upper };
    }

    function transitionOps(owner: string): TransitionOps {
        return {
            readBatch: (cursor, upper) => {
                const pinned = upper ?? String(summary.value?.transitionSequence ?? cursor);

                return readTransitions(cursor, pinned);
            },
            reseed: async () => {
                transitionRun = undefined;
                notice.value = "problems changed while you were away.";
            },
            reduce: (staged, changes) => {
                const known = new Set(staged.map((entry) => entry.sequence));
                staged.push(...changes.filter((entry) => !known.has(entry.sequence)));
            },
            commit: (staged) => staged.splice(0, staged.length),
            present: (entries) => {
                if (summary.value?.ownerId === owner) announce(entries);
            },
        };
    }

    /**
     * Drains the changes the summary says were made since the last drain, open or closed; a drain already running
     * reads the rest when it ends, and a failed read keeps its staged changes for the next summary.
     */
    async function drainTransitions(): Promise<void> {
        const allowed = summary.value;

        if (!allowed) {
            return;
        }

        transitionRun ??= replayRun(String(allowed.transitionSequence), []);
        const run = transitionRun;

        if (run.busy || Number(run.committed) >= allowed.transitionSequence) {
            return;
        }

        try {
            await drain(run, transitionOps(allowed.ownerId));
        } catch {
            return;
        }

        if (transitionRun === run && Number(run.committed) < (summary.value?.transitionSequence ?? 0)) {
            await drainTransitions();
        }
    }

    /**
     * Ends the drain in hand: what it staged is dropped, and the next drain starts from the summary it then sees.
     */
    function endTransitions(): void {
        if (transitionRun) endRun(transitionRun);
        transitionRun = undefined;
    }

    /**
     * The parameters a further page of the open problems is read under.
     */
    function consoleParameters(): Record<string, string> {
        return { problemSeverity: view.value.severity ?? "", problemSection: "open" };
    }

    /**
     * The parameters a further page of the open group is read under: its section, Today or Earlier, the zone and the
     * pinned local day.
     */
    function historyParameters(): Record<string, string | boolean> {
        return {
            historySection: historyView.value?.section ?? "",
            historyOlder: historyView.value?.older ?? false,
            historyZone: zone,
            historyDay: historyDay.value,
        };
    }

    /**
     * The query the shown reads ask with.
     */
    function query(): Record<string, string | number | boolean> {
        return {
            ...consoleParameters(),
            ...historyParameters(),
            helpQuery: pickerView.value.query ?? "",
            helpCursor: pickerView.value.cursor ?? "",
        };
    }

    /**
     * At local midnight the Today and Earlier groups move on a day: the pinned day moves, and the day's watcher
     * reads only an open history again under the new partition, so its old cursor cannot add to it.
     */
    function watchMidnight(): void {
        clearTimeout(midnightTimer);
        midnightTimer = setTimeout(() => {
            historyDay.value = localDay(zone);
            watchMidnight();
        }, untilMidnight());
    }

    watch(historyDay, () => {
        if (historyView.value) readAgain("problemHistory");
    });

    function refresh(): void {
        const allowed = summary.value;

        if (!allowed || writer.form.processing) {
            return;
        }

        const only: (keyof Replies)[] = [];

        if (opened.value) only.push("problemConsole");
        if (opened.value && historyView.value) only.push("problemHistory");
        if (picking.value) only.push("problemHelp");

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
            data: query(),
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
        refusal.value = "";
    }

    function pick(item: ProblemListItemData): void {
        picking.value = item;
        refusal.value = "";
        readPicker({});
    }

    /**
     * Sends one write through the keyed form; a write whose answer was lost is checked through its receipt first.
     */
    function write(
        route: PageActionRoute,
        body: RequestPayload,
        after: (flash: Record<string, unknown>) => void = ignoreFlash,
    ): void {
        if (writer.uncertain.value !== undefined) {
            refusal.value = "";
            void writer.retry();

            return;
        }

        if (writer.busy.value) {
            return;
        }

        refusal.value = "";
        writer.send(
            route,
            body,
            {
                onAccepted: after,
                onRefused: (reason) => (refusal.value = reason ?? ""),
                onUncertain: () => (refusal.value = "The journal did not confirm the change."),
                onFinish: refresh,
            },
            ["problemSummary"],
        );
    }

    function act(action: ProblemAction, problem?: ProblemListItemData): void {
        const target = problem && { id: problem.id, version: problem.version };
        write(change(), { action, ...target });
    }

    function requestHelp(choice: ProblemHelpChoice, note: string): void {
        if (!picking.value) {
            return;
        }

        const { id, version } = picking.value;
        write(help(), { id, version, note, ...choice }, (flash) => {
            handoffUrl.value = typeof flash.problemHandoffUrl === "string" ? flash.problemHandoffUrl : "";
            closePicker();
        });
    }

    watch(
        protectedViewGeneration,
        (next) => {
            generation = next;
            cancel?.();
            endTransitions();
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
        endTransitions();
        handoffUrl.value = "";
    });

    watch([summary, opened, liveGeneration], () => refresh(), { immediate: true });
    watch(summary, () => void drainTransitions(), { immediate: true });
    watchMidnight();

    onBeforeUnmount(() => {
        cancel?.();
        removePurger();
        clearTimeout(pulseTimer);
        clearTimeout(pingTimer);
        clearTimeout(midnightTimer);
        endTransitions();
    });

    return {
        summary,
        consoleParameters,
        historyParameters,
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
        handoffUrl,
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
