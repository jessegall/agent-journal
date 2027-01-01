import { onBeforeUnmount } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";

const ANSWER_SHOWN = ".CodeAnswerShown";

type AnswerShown = { type: string; path: string; filesKey: string; answer: CodeAnswerData | null };

/**
 * One search of the files at a time, asked of the project or copy the editor shows. Each has a handle of its own, so an
 * answer to an earlier one is dropped.
 */
export function useAskedSearch(filesKey: string | null, types: string[], hold: (answer: CodeAnswerData) => void) {
    let handle: string | null = null;

    useViewerEvent<AnswerShown>(ANSWER_SHOWN, take);
    onBeforeUnmount(giveUp);

    function ask(search: Record<string, unknown>): void {
        if (filesKey === null) return;

        handle = `s${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;

        reloadProps({ only: ["isSearching"], data: { search: { handle, ...search } }, preserveUrl: true });
    }

    // Ends the search, so nothing more is read for it.
    function giveUp(): void {
        if (handle === null) return;

        handle = null;
        reloadProps({ only: ["isSearching"], data: { giveUp: 1 }, preserveUrl: true });
    }

    function take({ type, path, filesKey: from, answer }: AnswerShown): void {
        if (!types.includes(type) || from !== filesKey || path !== handle) return;

        if (answer === null) fetch(path);
        else hold(answer);
    }

    // The server keeps a big answer for a moment.
    function fetch(asked: string): void {
        reloadProps({
            only: ["answers"],
            data: { searches: [asked] },
            preserveUrl: true,
            onSuccess: ({ props }) => {
                const [answer] = props.answers as CodeAnswerData[];

                if (asked === handle && answer !== undefined) hold(answer);
            },
        });
    }

    return { ask, giveUp };
}
