import { load, LoaderCancelled, chatEarlierOutput, chatLaterOutput } from "@shared/loaders";
import { listenOnUserChannel } from "@shared/liveEvents";
import type { EarlierOutputData, LaterOutputData, OutputBlockData } from "@generated/types/chat";
import { computed, onScopeDispose, ref, watch } from "vue";

/**
 * What a terminal holds: its lines, a block for each stream, where its earlier lines continue and where its newer lines
 * start.
 */
export type TerminalOutput = {
    blocks: readonly OutputBlockData[];
    earlier: EarlierOutputData | null;
    later: LaterOutputData | null;
};

const OUTPUT_CHANGED_EVENT = "process.output-changed";

/**
 * A block the terminal holds and changes: its own copy of the lines and the open flag.
 */
type HeldBlock = { stream: OutputBlockData["stream"]; lines: string[]; isLastLineOpen: boolean };

function heldCopyOf(block: OutputBlockData): HeldBlock {
    return { stream: block.stream, lines: [...block.lines], isLastLineOpen: block.isLastLineOpen };
}

/**
 * A terminal's lines kept current: scrolling up reads the earlier lines a page at a time, and each time its run says it
 * printed more, it reads only the lines after its own cursor and adds them below. What the server sends again replaces
 * the lines until earlier lines were read, and from then the terminal keeps its own.
 */
export function useTerminalOutput(sent: () => TerminalOutput) {
    const blocks = ref<HeldBlock[]>([]);
    const earlier = ref<EarlierOutputData | null>(null);
    const later = ref<LaterOutputData | null>(null);
    const hasReadEarlier = ref(false);
    const isReadingEarlier = ref(false);
    const hasFailed = ref(false);
    let isReadingLater = false;
    let isLaterWanted = false;

    watch(sent, adopt, { immediate: true });

    const lines = computed(() => blocks.value.flatMap((block) => block.lines));
    const hasEarlier = computed(() => earlier.value !== null);

    function adopt(output: TerminalOutput): void {
        if (hasReadEarlier.value) return;

        blocks.value = output.blocks.map(heldCopyOf);
        earlier.value = output.earlier;
        later.value = output.later;
    }

    async function readEarlier(): Promise<void> {
        const from = earlier.value;

        if (from === null || isReadingEarlier.value) return;

        isReadingEarlier.value = true;
        hasFailed.value = false;

        try {
            const answer = await load(chatEarlierOutput, from);

            if (answer.status !== "ok") {
                hasFailed.value = true;
                return;
            }

            hasReadEarlier.value = true;
            answer.value.blocks.slice().reverse().forEach(prepend);
            earlier.value = answer.value.earlier;
        } catch (error) {
            if (!(error instanceof LoaderCancelled)) hasFailed.value = true;
        } finally {
            isReadingEarlier.value = false;
        }
    }

    async function readLater(): Promise<void> {
        const from = later.value;

        if (from === null) return;

        if (isReadingLater) {
            isLaterWanted = true;
            return;
        }

        isReadingLater = true;

        try {
            const answer = await load(chatLaterOutput, from);

            if (answer.status === "ok") {
                answer.value.blocks.forEach(append);
                later.value = answer.value.later;
            }
        } catch (error) {
            if (!(error instanceof LoaderCancelled)) throw error;
        } finally {
            isReadingLater = false;
        }

        if (isLaterWanted) {
            isLaterWanted = false;
            await readLater();
        }
    }

    function prepend(block: OutputBlockData): void {
        const first = blocks.value[0];

        if (first !== undefined && first.stream === block.stream) {
            first.lines.unshift(...block.lines);
            return;
        }

        blocks.value.unshift(heldCopyOf(block));
    }

    function append(block: OutputBlockData): void {
        const kept = blocks.value.findLast((each) => each.stream === block.stream);

        if (kept === undefined) {
            if (block.lines.length > 0) blocks.value.splice(placeOf(block), 0, heldCopyOf(block));
            return;
        }

        if (kept.isLastLineOpen) kept.lines.pop();

        kept.lines.push(...block.lines);
        kept.isLastLineOpen = block.isLastLineOpen;
    }

    /**
     * Where a stream's first block goes: before the block of the first stream the terminal shows after it.
     */
    function placeOf(block: OutputBlockData): number {
        const order = later.value?.starts.map((start) => start.stream) ?? [];
        const rank = order.indexOf(block.stream);
        const after = blocks.value.findIndex((each) => order.indexOf(each.stream) > rank);

        return after === -1 ? blocks.value.length : after;
    }

    const stopListening = listenOnUserChannel(OUTPUT_CHANGED_EVENT, (payload) => {
        const runId = (payload as { runId?: string }).runId;

        if (later.value !== null && runId === later.value.runId) void readLater();
    });

    onScopeDispose(stopListening);

    return { lines, hasEarlier, isReadingEarlier, hasFailed, readEarlier, readLater };
}
