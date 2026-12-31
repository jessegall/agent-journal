import { onBeforeUnmount, ref, shallowRef } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import type {
    ProjectNamesData,
    ProjectReadRefusal,
    ProjectTextData,
    ProjectTextMatchData,
} from "@generated/types/projects";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { FoundFile } from "../searchMarks";

const ANSWER_SHOWN = ".CodeAnswerShown";

/** How long typing has to rest before a search is asked. */
const PAUSE_MILLISECONDS = 120;

/** How many matching lines a search for text stops at. */
const ENOUGH_MATCHES = 50;

type AnswerShown = { type: string; path: string; filesKey: string; answer: CodeAnswerData | null };

/** What a person looks for, in the names or the text of the files; `near` is the folder they are in. */
export type Wanted = {
    query: string;
    folder: string | null;
    near: string | null;
    recent: string[];
    text?: boolean;
    matchCase?: boolean;
    wholeWords?: boolean;
};

/**
 * The search for files by name in the project or copy the editor shows. Each search has a handle of its own, so an answer to
 * an earlier one is dropped.
 */
export function useFileSearch(filesKey: string | null) {
    const files = shallowRef<FoundFile[]>([]);
    const matches = shallowRef<ProjectTextMatchData[]>([]);
    const searched = ref(0);
    const skipped = ref(0);
    const more = ref(0);
    const listed = ref(0);
    const isSearching = ref(false);
    const isCut = ref(false);
    const refusal = ref<ProjectReadRefusal | null>(null);

    let handle: string | null = null;
    let wanted: Wanted | null = null;
    let next: string | null = null;
    let isAppending = false;
    let pause: ReturnType<typeof setTimeout> | undefined;

    useViewerEvent<AnswerShown>(ANSWER_SHOWN, take);
    onBeforeUnmount(stop);

    function search(asked: Wanted): void {
        clearTimeout(pause);
        wanted = asked;
        isSearching.value = true;
        pause = setTimeout(() => send(), PAUSE_MILLISECONDS);
    }

    function readMore(): void {
        if (next !== null) send({ cursor: next });
    }

    // Has the list of names made anew, such as after the machine was away.
    function retry(): void {
        send({ again: true });
    }

    function send(extra: { cursor?: string; again?: boolean } = {}): void {
        if (filesKey === null || wanted === null) return;

        handle = `s${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;
        isAppending = extra.cursor !== undefined;
        isSearching.value = true;
        refusal.value = null;
        matches.value = [];
        searched.value = 0;
        skipped.value = 0;

        reloadProps({
            only: ["isSearching"],
            data: { search: { handle, ...wanted, ...extra } },
            preserveUrl: true,
        });
    }

    // Ends the search, so nothing more is read for it.
    function stop(): void {
        clearTimeout(pause);

        const wasAsked = handle !== null;

        handle = null;
        next = null;
        isSearching.value = false;
        files.value = [];
        matches.value = [];
        more.value = 0;
        refusal.value = null;

        if (wasAsked) reloadProps({ only: ["isSearching"], data: { giveUp: 1 }, preserveUrl: true });
    }

    function take({ type, path, filesKey: from, answer }: AnswerShown): void {
        if ((type !== "names" && type !== "text") || from !== filesKey || path !== handle) return;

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

    function hold(answer: CodeAnswerData): void {
        const names = answer.names as ProjectNamesData | null;
        const text = answer.text as ProjectTextData | null;

        if (text !== null) {
            holdText(text);

            return;
        }

        if (names === null) {
            refusal.value = answer.refusal;
            isSearching.value = answer.refusal === "preparing";

            return;
        }

        refusal.value = null;
        files.value = isAppending && !names.isRestarted ? [...files.value, ...names.files] : names.files;
        more.value = names.more;
        listed.value = names.listed;
        isCut.value = names.isCut;
        isSearching.value = names.isReading;
        next = names.next;
    }

    // Each slice of a search for text adds its lines to those before.
    function holdText(text: ProjectTextData): void {
        refusal.value = null;
        matches.value = [...matches.value, ...text.matches];
        searched.value = text.searched;
        skipped.value += text.skipped;
        listed.value = text.total;
        isCut.value = text.isCut;
        isSearching.value = text.isReading || (text.next !== null && matches.value.length < ENOUGH_MATCHES);
    }

    return {
        files,
        matches,
        searched,
        skipped,
        more,
        listed,
        isSearching,
        isCut,
        refusal,
        search,
        readMore,
        retry,
        stop,
    };
}
