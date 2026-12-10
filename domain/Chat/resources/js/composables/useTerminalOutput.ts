import { router, usePage, useProp } from "@inertiajs/vue3";
import type { InfiniteScrollRef, ReloadOptions } from "@inertiajs/core";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import type { Ref } from "vue";
import type { StreamPositionData, TerminalFragmentData, TerminalLinesPageData, TerminalStatusData } from "@generated/types/chat";
import type { ScrollReadFailureData, TerminalScrollScopeData } from "@generated/types/chat";
import { onReconnected } from "@shared/retainedPages";
import { contiguousEnds, terminalLines } from "./terminalLines";

const outputChanged = "process.output-changed";
const nextReadBudget = 16 * 1024;
const hostByteBudget = 256 * 1024;
const initialLineLimit = 100;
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
    let waitingForOutput = false;
    let seededSegment: string | null | undefined;
    let requestedGap: string | undefined;
    const restore = ref<TerminalAnchor>();
    const position = ref<TerminalAnchor>();

    const current = computed(() => {
        const response = output.value;
        if (refused.value || status.value?.status === "refused" || response?.status !== "ready" || !("fragments" in response)) return undefined;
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
    const byteEnds = computed(() => contiguousEnds(fragments.value));
    const missingFrom = computed<TerminalAnchor | undefined>(() => {
        for (const [stream, end] of byteEnds.value) {
            if (fragments.value.some((fragment) => fragment.stream === stream && fragment.startByte > end)) {
                return { stream, byte: end, top: 0 };
            }
        }
        return undefined;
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
        return false;
    }

    function succeed(): void {
        failed.value = false;
    }

    function finish(): void {
        byteReads.delete(scope.output);
        active = false;
        cancel = undefined;
        drain();
    }

    function seed(anchor?: TerminalAnchor): void {
        if (active || refused.value) return;
        if (!hasCapacity(true)) {
            fail();
            return;
        }

        finalized.value = false;
        waitingForOutput = false;
        router.reload({
            ...parameters,
            only: [scope.output, scope.status],
            reset: [scope.output],
            preserveUrl: true,
            data: { occurrence: scope.token, terminalStream: anchor?.stream, terminalByte: anchor?.byte },
            onSuccess: () => {
                if (current.value === undefined || run.value === undefined) {
                    failed.value = true;
                    return;
                }
                seededSegment = run.value.segmentId;
                if (current.value.segmentId !== seededSegment) {
                    failed.value = true;
                    return;
                }
                succeed();
                restore.value = anchor;
            },
        });
    }

    function keepPosition(anchor: TerminalAnchor | undefined): void {
        position.value = anchor;
        router.remember(anchor, rememberKey);
    }

    function readStatus(): void {
        if (active || refused.value) return;

        dirty = false;
        waitingForOutput = false;
        router.reload({
            ...parameters,
            only: [scope.status],
            onStart: () => (active = true),
            preserveUrl: true,
            onSuccess: () => {
                failed.value = run.value === undefined;
            },
        });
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

        if (active || refused.value || finalized.value || failed.value) return;
        if (shown === undefined) return;
        if (observed !== undefined && shown.segmentId !== observed.segmentId) {
            if (shown.segmentId === seededSegment) seed();
            return;
        }
        if (dirty || observed === undefined) {
            readStatus();
            return;
        }
        const gap = missingFrom.value;
        if (gap !== undefined) {
            const requested = gap.stream + ":" + gap.byte;
            if (requestedGap === requested) return;
            requestedGap = requested;
            seed(gap);
            return;
        }
        requestedGap = undefined;
        if (!waitingForOutput && hasUnseenBytes() && scroll.value?.hasNext()) {
            if (!hasCapacity()) {
                seed(position.value);
                return;
            }
            const before = size();
            scroll.value.fetchNext({ onSuccess: () => {
                succeed();
                waitingForOutput = size() <= before;
            } });
            return;
        }
        if (observed.isFinished && !hasUnseenBytes()) {
            finalized.value = true;
        }
    }

    function older(): void {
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
        waitingForOutput = false;
        dirty = true;
        if (!active) readStatus();
    }

    function retry(): void {
        succeed();
        if (current.value === undefined) seed();
        else wake();
    }

    watch(scroll, drain);
    watch(() => run.value?.segmentId, (segment, before) => {
        if (before === undefined || segment === before) return;
        cancel?.();
        requestedGap = undefined;
        finalized.value = false;
        waitingForOutput = false;
    });
    watch([output, status], ([bytes, state]) => {
        if (bytes?.status === "refused" || state?.status === "refused") {
            refused.value = true;
            cancel?.();
            router.clearHistory();
        }
        if (bytes?.status === "expired") renew();
        drain();
    });
    const stopListening = router.on("live", ({ detail }) => {
        if (detail.event !== outputChanged || !detail.props.includes(scope.status)) return;

        const payload = detail.payload;
        if (typeof payload === "object" && payload !== null && "runId" in payload && payload.runId === scope.runId) {
            wake();
        }

        // The signed occurrence belongs to this terminal and travels only on its own reload.
        return false;
    });
    onReconnected(wake);
    onMounted(() => seed(router.restore<TerminalAnchor>(rememberKey)));
    onScopeDispose(() => {
        refused.value = true;
        cancel?.();
        stopListening();
        byteReads.delete(scope.output);
        router.replaceProp(scope.output, undefined);
        router.replaceProp(scope.status, undefined);
    });

    return { current, lines, run, parameters, refused, failed, hasHiddenLines, older, retry, wake, restore, keepPosition };
}
