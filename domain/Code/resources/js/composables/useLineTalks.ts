import { computed, onBeforeUnmount, shallowRef, watch, type ComputedRef, type ShallowRef } from "vue";
import { placedKeys, quotedWordsOf, talksOf, useOpenedTalk } from "@domain/comments/exports/commentTalk";
import type { QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import type { LineLook } from "@components/code/lineLook";
import type { CodeWordsData } from "@generated/types/code";
import { linesOfQuote, plainOfFile, type MarkedLines } from "../codeMarks";

/** A talk and where it stands now: its lines, or the line it stood on when its words are gone. */
type PlacedTalk = { key: string; lines: MarkedLines; isFound: boolean };

/**
 * The talks about the lines of the open file, the one that is open and the mark of each. A talk that began as a question
 * has its place in the chat alone.
 */
export function useLineTalks(
    comments: () => CodeWordsData[],
    text: () => string,
): ReturnType<typeof useOpenedTalk<CodeWordsData>> & {
    looks: ComputedRef<Map<number, LineLook>>;
    written: ShallowRef<QuotedWords | null>;
    linesOfKey: (key: string) => MarkedLines | null;
    openAt: (line: number) => void;
} {
    const written = shallowRef<QuotedWords | null>(null);
    const talksOnFile = computed(() => talksOf(comments()));

    const shown = computed(() =>
        talksOnFile.value.filter(({ start }) => !start.isQuestion).flatMap(({ start, answers }) => [start, ...answers]),
    );

    const opened = useOpenedTalk(() => shown.value, written);

    const placed = computed<PlacedTalk[]>(() => {
        const plain = plainOfFile(text());
        const last = text().split("\n").length;

        return talksOf(shown.value).map(({ key, start }) => {
            const quoted = quotedWordsOf(start);
            const found = quoted === null ? null : linesOfQuote(plain, quoted);
            const line = Math.min(start.firstLine, last);

            return {
                key,
                lines: found ?? { firstLine: line, lastLine: line },
                isFound: found !== null,
            };
        });
    });

    const looks = computed(() => {
        const drawn = new Map<number, LineLook>();
        const starting = new Map<number, number>();

        for (const { lines, isFound } of placed.value) {
            for (let line = lines.firstLine; isFound && line <= lines.lastLine; line++) {
                drawn.set(line, { ...drawn.get(line), tone: "marked" });
            }

            starting.set(lines.firstLine, (starting.get(lines.firstLine) ?? 0) + 1);
        }

        for (const [line, number] of starting) {
            const label = translate("code.frontend.marks.open", { count: number });

            drawn.set(line, { ...drawn.get(line), count: { number, label } });
        }

        return drawn;
    });

    watch(
        placed,
        (talks) => {
            placedKeys.value = talks
                .filter(({ isFound }) => isFound)
                .toSorted((one, other) => one.lines.firstLine - other.lines.firstLine)
                .map(({ key }) => key);
        },
        { immediate: true },
    );

    onBeforeUnmount(() => (placedKeys.value = []));

    function linesOfKey(key: string): MarkedLines | null {
        return placed.value.find((talk) => talk.key === key)?.lines ?? null;
    }

    function openAt(line: number): void {
        const talk = placed.value.find(({ lines }) => lines.firstLine === line);

        if (talk) opened.open(talk.key);
    }

    return { ...opened, looks, written, linesOfKey, openAt };
}
