import { onBeforeUnmount, ref, shallowRef } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import type {
    ProjectNamesData,
    ProjectReadRefusal,
    ProjectTextData,
    ProjectTextMatchData,
} from "@generated/types/projects";
import type { FoundFile } from "../searchMarks";
import { useAskedSearch } from "./useAskedSearch";

/** How long typing has to rest before a search is asked. */
const PAUSE_MILLISECONDS = 120;

/** How many matching lines a search for text stops at. */
const ENOUGH_MATCHES = 50;

/** What a person looks for, in the names or the text of the files; `near` is the folder they are in. */
export type Wanted = {
    query: string;
    folder: string | null;
    near: string | null;
    recent: string[];
    text?: boolean;
    matchCase?: boolean;
    wholeWords?: boolean;
    ending?: string;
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

    let wanted: Wanted | null = null;
    let next: string | null = null;
    let isAppending = false;
    let pause: ReturnType<typeof setTimeout> | undefined;

    const channel = useAskedSearch(filesKey, ["names", "text"], hold);

    onBeforeUnmount(() => clearTimeout(pause));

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

        isAppending = extra.cursor !== undefined;
        isSearching.value = true;
        refusal.value = null;
        matches.value = [];
        searched.value = 0;
        skipped.value = 0;

        channel.ask({ ...wanted, ...extra });
    }

    // Ends the search, so nothing more is read for it.
    function stop(): void {
        clearTimeout(pause);

        next = null;
        isSearching.value = false;
        files.value = [];
        matches.value = [];
        more.value = 0;
        refusal.value = null;
        channel.giveUp();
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
