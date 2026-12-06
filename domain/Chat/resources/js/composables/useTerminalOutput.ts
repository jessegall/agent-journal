import { router, usePage, usePoll, useProp } from "@inertiajs/vue3";
import type { InfiniteScrollRef, ReloadOptions } from "@inertiajs/core";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import type { Ref } from "vue";
import type { StreamPositionData, TerminalFragmentData, TerminalLinesPageData, TerminalStatusData } from "@generated/types/chat";
import type { ScrollReadFailureData, TerminalScrollScopeData } from "@generated/types/chat";
import { listenOnUserChannel } from "@shared/liveEvents";
import { onReconnected } from "@shared/retainedPages";
import { terminalLines } from "./terminalLines";

const outputChanged = "process.output-changed";
const nextReadBudget = 16 * 1024;
const hostByteBudget = 256 * 1024;
const initialLineLimit = 100;
const statusInterval = 5_000;
const byteReads = new Set<string>();

export type TerminalAnchor = StreamPositionData & { top: number };


export function useTerminalOutput(
    scope: TerminalScrollScopeData,
    scroll: Readonly<Ref<InfiniteScrollRef | null>>,
    dock: boolean,
    rememberKey: string,
    renew: () => void,
) {
    const page = usePage();
    const { value: output } = useProp<TerminalLinesPageData | ScrollReadFailureData>(scope.output);
    const { value: status } = useProp<TerminalStatusData | ScrollReadFailureData>(scope.status);
    const failed = ref(false);
    const refused = ref(false);
    const shownLimit = ref(initialLineLimit);
    const finalized = ref(false);
    let cancel: (() => void) | undefined;
    let active = false;
    let dirty = false;
    let finalReadWanted = false;
    let pollingDelay = statusInterval;
    let retryAt = 0;
    const restore = ref<TerminalAnchor>();
    const position = ref<TerminalAnchor>();

    const current = computed(() => {
        const response = output.value;
        const isRefused = refused.value || status.value?.status === "refused";
        const hasFragments = response?.status === "ready" && "fragments" in response;
        if (isRefused || !hasFragments) return undefined;
        return response.scope === scope.output && page.scrollProps?.[scope.output] !== undefined ? response : undefined;
    });
    const run = computed(() => {
        const response = status.value;
        return response?.status === "ready" && "ends" in response ? response : undefined;
    });
    const fragments = computed(() => current.value?.fragments ?? []);
    const allLines = computed(() => terminalLines(fragments.value, finalized.value, dock));
    const lines = computed(() => allLines.value.slice(-shownLimit.value));
    const hasHiddenLines = computed(() => allLines.value.length > shownLimit.value);
    const byteEnds = computed(() => {
        const ends = new Map<string, number>();
        for (const fragment of fragments.value) {
            ends.set(fragment.stream, Math.max(ends.get(fragment.stream) ?? 0, fragment.endByte));
        }
        return ends;
    });
    const parameters: ReloadOptions = {
        data: { occurrence: scope.token },
        preserveErrors: true,
        onStart: () => {
            byteReads.add(scope.output);
            active = true;
        },
        onCancelToken: (token) => (cancel = token.cancel),
        onNetworkError: fail,
        onHttpException: fail,
        onFinish: finish,
    };

    function size(): number {
        return [...byteEnds.value.values()].reduce((total, end) => total + end, 0);
    }

    function fail(): false {
        failed.value = true;
        dirty = true;
        retryAt = Date.now() + pollingDelay;
        pollingDelay = Math.min(30_000, pollingDelay * 2);
        return false;
    }

    function succeed(): void {
        failed.value = false;
        pollingDelay = statusInterval;
        retryAt = 0;
    }

    function finish(): void {
        byteReads.delete(scope.output);
        active = false;
        cancel = undefined;
        if (!refused.value && Date.now() >= retryAt) drain();
    }

    function seed(anchor?: TerminalAnchor): void {
        if (active || refused.value) return;
        if (!hasCapacity(true)) {
            fail();
            return;
        }

        finalized.value = false;
        finalReadWanted = false;
        router.reload({
            ...parameters,
            only: [scope.output],
            reset: [scope.output],
            preserveUrl: true,
            data: { occurrence: scope.token, terminalStream: anchor?.stream, terminalByte: anchor?.byte },
            onSuccess: () => {
                succeed();
                restore.value = anchor;
            },
        });
    }

    function keepPosition(anchor: TerminalAnchor | undefined): void {
        position.value = anchor;
        router.remember(anchor, rememberKey);
    }

    function statusOptions(): ReloadOptions {
        return {
            ...parameters,
            only: [scope.status],
            onStart: () => (active = true),
            preserveUrl: true,
            onBefore: () => !refused.value && !active && Date.now() >= retryAt,
            onSuccess: () => {
                dirty = false;
                succeed();
                if (finalReadWanted && run.value?.isFinished && !hasUnseenBytes()) {
                    finalized.value = true;
                    poll.stop();
                }
            },
        };
    }

    const poll = usePoll(statusInterval, statusOptions, { autoStart: false, mode: "rest", background: "pause" });

    function readStatus(): void {
        if (active || refused.value || Date.now() < retryAt) return;
        router.reload(statusOptions());
    }

    function hasUnseenBytes(): boolean {
        return run.value?.ends.some(({ stream, byte }) => (byteEnds.value.get(stream) ?? 0) < byte) ?? false;
    }

    function hasCapacity(replacing = false): boolean {
        const bytes = Object.entries(page.props).reduce((total, [name, value]) => {
            if (replacing && name === scope.output) return total;
            if (!name.startsWith("terminalOutput_") || typeof value !== "object" || value === null || !("fragments" in value)) {
                return total;
            }
            return total + (value.fragments as TerminalFragmentData[])
                .reduce((sum, { startByte, endByte }) => sum + endByte - startByte, 0);
        }, 0);

        return bytes + (byteReads.size + 1) * nextReadBudget <= hostByteBudget;
    }

    function drain(): void {
        const observed = run.value;
        const shown = current.value;

        const isStopped = refused.value || finalized.value || failed.value;
        if (active || isStopped) return;
        if (shown === undefined || (observed !== undefined && shown.segmentId !== observed.segmentId)) {
            seed();
            return;
        }
        if (dirty || observed === undefined) {
            readStatus();
            return;
        }
        if (hasUnseenBytes() && scroll.value?.hasNext()) {
            if (!hasCapacity()) {
                seed(position.value);
                return;
            }
            const before = size();
            scroll.value.fetchNext({ onSuccess: () => {
                succeed();
                if (size() <= before) retryAt = Date.now() + statusInterval;
            } });
            return;
        }
        if (observed.isFinished && !hasUnseenBytes() && !finalReadWanted) {
            finalReadWanted = true;
            readStatus();
        }
    }

    function earlier(): void {
        if (hasHiddenLines.value) {
            shownLimit.value += initialLineLimit;
            return;
        }
        if (!hasCapacity()) {
            seed(position.value);
            return;
        }
        shownLimit.value += initialLineLimit;
        scroll.value?.fetchPrevious({ onSuccess: succeed });
    }

    function wake(): void {
        finalized.value = false;
        finalReadWanted = false;
        dirty = true;
        if (!active) readStatus();
    }

    function retry(): void {
        succeed();
        if (current.value === undefined) seed();
        else wake();
    }

    watch(scroll, drain);
    watch([output, status], ([bytes, state]) => {
        if (bytes?.status === "refused" || state?.status === "refused") {
            refused.value = true;
            cancel?.();
            poll.stop();
            router.clearHistory();
        }
        if (bytes?.status === "expired") renew();
    });
    const stopListening = listenOnUserChannel(outputChanged, (payload) => {
        if ((payload as { runId?: string }).runId === scope.runId) wake();
    });
    onReconnected(wake);
    onMounted(() => {
        seed(router.restore<TerminalAnchor>(rememberKey));
        poll.start();
    });
    onScopeDispose(() => {
        refused.value = true;
        poll.stop();
        cancel?.();
        stopListening();
        byteReads.delete(scope.output);
        router.replaceProp(scope.output, undefined);
        router.replaceProp(scope.status, undefined);
    });

    return { current, lines, run, parameters, refused, failed, hasHiddenLines, earlier, retry, wake, restore, keepPosition };
}
