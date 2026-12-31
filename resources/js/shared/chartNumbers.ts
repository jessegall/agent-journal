import { router } from "@inertiajs/vue3";
import { onScopeDispose, reactive } from "vue";
import { followAnswer } from "@shared/liveListening";
import type { ChartNumbersData, ChartReplyData } from "@/generated/types/core";

/** What a chart line read last; none while the first read is on its way. */
export type ChartLineState = { numbers: ChartNumbersData | null; failed: boolean };

type Watched = {
    state: ChartLineState;
    holders: number;
    asked: number;
    stopFollowing: (() => void) | null;
    events: string;
};

/**
 * The numbers of the chart lines on the page. Every line asked for in the same moment is read in one request, and a line is
 * read again when one of its broadcasts arrives, or when the tab is looked at again. A later answer never loses to an
 * earlier one.
 */
class ChartNumbers {
    private readonly watched = new Map<string, Watched>();

    private readonly waiting = new Set<string>();

    private isPlanned = false;

    private requests = 0;

    constructor() {
        if (typeof document === "undefined") return;

        document.addEventListener("visibilitychange", () => {
            if (!document.hidden) this.askAgain([...this.watched.keys()]);
        });
    }

    /** Follows a line until the calling scope ends. */
    follow(line: string): ChartLineState {
        const watched = this.watched.get(line) ?? this.add(line);

        watched.holders++;
        onScopeDispose(() => this.release(line));

        return watched.state;
    }

    askAgain(lines: string[]): void {
        lines.forEach((line) => this.waiting.add(line));

        if (this.isPlanned || this.waiting.size === 0) return;

        this.isPlanned = true;
        setTimeout(() => this.send());
    }

    private add(line: string): Watched {
        const watched: Watched = {
            state: reactive<ChartLineState>({ numbers: null, failed: false }),
            holders: 0,
            asked: 0,
            stopFollowing: null,
            events: "",
        };

        this.watched.set(line, watched);
        this.askAgain([line]);

        return watched;
    }

    private release(line: string): void {
        const watched = this.watched.get(line);

        if (!watched || --watched.holders > 0) return;

        watched.stopFollowing?.();
        this.watched.delete(line);
        this.waiting.delete(line);
    }

    private send(): void {
        const lines = [...this.waiting].filter((line) => this.watched.has(line));
        const request = ++this.requests;

        this.isPlanned = false;
        this.waiting.clear();

        if (lines.length === 0) return;

        lines.forEach((line) => (this.watched.get(line)!.asked = request));

        router.reload({
            only: ["chartReply"],
            data: { chartSources: lines },
            preserveUrl: true,
            preserveErrors: true,
            showProgress: false,
            onSuccess: (page) => this.take(request, (page.props as { chartReply?: ChartReplyData }).chartReply),
            onHttpException: () => this.fail(request, lines),
            onNetworkError: () => this.fail(request, lines),
        });
    }

    private take(request: number, reply: ChartReplyData | undefined): void {
        reply?.charts.forEach((numbers) => {
            const watched = this.watched.get(numbers.source);

            if (!watched || watched.asked > request) return;

            watched.state.numbers = numbers;
            watched.state.failed = false;
            this.listen(numbers.source, watched, numbers.events);
        });
    }

    private fail(request: number, lines: string[]): void {
        lines.forEach((line) => {
            const watched = this.watched.get(line);

            if (watched && watched.asked === request) watched.state.failed = true;
        });
    }

    /** Listens for the broadcasts of a line; the first time also asks once more, for what changed meanwhile. */
    private listen(line: string, watched: Watched, events: string[]): void {
        const names = events.join(" ");

        if (names === watched.events) return;

        watched.stopFollowing?.();
        watched.events = names;
        watched.stopFollowing = events.length > 0 ? followAnswer(events, false, () => this.askAgain([line])) : null;
    }
}

export const chartNumbers = new ChartNumbers();
