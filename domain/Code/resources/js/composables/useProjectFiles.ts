import { onMounted, shallowReactive } from "vue";
import type { CodeAnswerData, CodeReadLimitsData } from "@generated/types/code";
import type { ProjectQuestionType } from "@generated/types/projects";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";
import { newAskedName } from "../askedName";

const ANSWER_SHOWN = ".CodeAnswerShown";

/** What the tab's channel gets each time it listens, the first time and after a lost connection. */
const LISTENING = ".pusher:subscription_succeeded";

type Question = { type: ProjectQuestionType; path: string };

/** An answer that was sent, to the read of that name; without the answer itself when it was too big. */
type AnswerShown = Question & { filesKey: string; read: string | null; answer: CodeAnswerData | null };

/** The folders and files of the project or copy that was opened last, so going back to it shows them at once. */
const held = {
    filesKey: "",
    answers: shallowReactive(new Map<string, CodeAnswerData>()),
    /** The latest read of each question by its name, and whether its answer came. */
    reads: new Map<string, { name: string; isDelivered: boolean }>(),
};

function keyOf({ type, path }: Question): string {
    return `${type}:${path}`;
}

/** The questions as the address of the page takes them. */
function asData(questions: Question[]): { folders: string[]; files: string[] } {
    const pathsOf = (type: ProjectQuestionType) =>
        questions.filter((asked) => asked.type === type).map(({ path }) => path);

    return { folders: pathsOf("folder"), files: pathsOf("file") };
}

/**
 * The folders and files of a project, or of a copy of it, as they were read. What is asked for is read by a job of the server and comes in a
 * broadcast; what was read before stays until then.
 */
export function useProjectFiles(
    filesKey: string | null,
    limits: CodeReadLimitsData,
): {
    folder: (path: string) => CodeAnswerData | undefined;
    file: (path: string) => CodeAnswerData | undefined;
    ask: (questions: Question[]) => void;
    retry: (questions: Question[]) => void;
    askUnloadable: () => void;
    keepOnly: (wanted: { folders: string[]; files: string[] }) => void;
} {
    const waiting = new Map<string, Question>();
    let isMounted = false;

    if (filesKey !== null && held.filesKey !== filesKey) {
        held.filesKey = filesKey;
        held.answers.clear();
        held.reads.clear();
    }

    useViewerEvent<AnswerShown>(ANSWER_SHOWN, take);
    // What was sent before the tab listened never came.
    useViewerEvent(LISTENING, askWaiting);

    onMounted(() => {
        isMounted = true;
        askWaiting();
    });

    function ask(questions: Question[]): void {
        add(questions, {});
    }

    // A person's press also has the program that reads the files fetched again.
    function retry(questions: Question[]): void {
        add(questions, { again: 1 });
    }

    // What could not be read for want of that program, read once it came.
    function askUnloadable(): void {
        const refused = [...held.answers.values()].filter(({ refusal }) => refusal === "program_unavailable");

        ask(refused.map(({ type, path }) => ({ type, path })));
    }

    // What is no longer open is not asked again.
    function keepOnly(wanted: { folders: string[]; files: string[] }): void {
        for (const [key, { type, path }] of waiting) {
            const open = type === "folder" ? wanted.folders : wanted.files;

            if (!open.includes(path)) waiting.delete(key);
        }
    }

    function add(questions: Question[], extra: { again?: 1 }): void {
        if (filesKey === null) return;

        for (const question of questions) waiting.set(keyOf(question), question);

        if (isMounted) send(questions, extra);
    }

    function askWaiting(): void {
        send([...waiting.values()]);
    }

    // In as many requests as it takes for the server to accept each.
    function send(questions: Question[], extra: { again?: 1 } = {}): void {
        const folders = questions.filter(({ type }) => type === "folder");
        const files = questions.filter(({ type }) => type === "file");
        const { mostFolders, mostFiles } = limits;
        const requests = Math.max(Math.ceil(folders.length / mostFolders), Math.ceil(files.length / mostFiles));

        for (let request = 0; request < requests; request++) {
            const folderBatch = folders.slice(request * mostFolders, (request + 1) * mostFolders);
            const fileBatch = files.slice(request * mostFiles, (request + 1) * mostFiles);

            sendOne([...folderBatch, ...fileBatch], extra);
        }
    }

    function sendOne(questions: Question[], extra: { again?: 1 }): void {
        const read = newAskedName("r");

        for (const question of questions) held.reads.set(keyOf(question), { name: read, isDelivered: false });

        reloadProps({ only: ["isReading"], data: { ...asData(questions), read, ...extra }, preserveUrl: true });
    }

    // Another project may be shown by now, or the question asked again.
    function isLatest(question: Question, read: string): boolean {
        return held.filesKey === filesKey && held.reads.get(keyOf(question))?.name === read;
    }

    function take({ filesKey: from, read, answer, type, path }: AnswerShown): void {
        const question = { type, path };

        if (from !== filesKey || read === null || !isLatest(question, read)) return;

        const latest = held.reads.get(keyOf(question))!;

        // A job that fails refuses all it was asked, also what it had delivered.
        if (latest.isDelivered && answer?.refusal === "unreadable") return;

        latest.isDelivered ||= answer?.refusal !== "preparing";

        if (answer === null) fetch(question, read);
        else hold(answer);
    }

    // The server keeps a big answer for a moment.
    function fetch(question: Question, read: string): void {
        reloadProps({
            only: ["answers"],
            data: { ...asData([question]), read },
            preserveUrl: true,
            onSuccess: ({ props }) => {
                if (!isLatest(question, read)) return;

                const [answer] = props.answers as CodeAnswerData[];

                hold(answer ?? { ...question, folder: null, file: null, refusal: "unreadable" });
            },
        });
    }

    function hold(answer: CodeAnswerData): void {
        const key = keyOf(answer);
        const isPreparing = answer.refusal === "preparing";

        if (!isPreparing) waiting.delete(key);

        // A program that starts again takes nothing away from what is shown.
        if (!isPreparing || held.answers.get(key)?.refusal !== null) held.answers.set(key, answer);
    }

    return {
        folder: (path) => held.answers.get(keyOf({ type: "folder", path })),
        file: (path) => held.answers.get(keyOf({ type: "file", path })),
        ask,
        retry,
        askUnloadable,
        keepOnly,
    };
}
