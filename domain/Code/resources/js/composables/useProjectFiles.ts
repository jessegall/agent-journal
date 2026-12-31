import { onMounted, shallowReactive } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import type { ProjectQuestionType } from "@generated/types/projects";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";

const ANSWER_SHOWN = ".CodeAnswerShown";

/** What the tab's channel gets each time it listens, the first time and after a lost connection. */
const LISTENING = ".pusher:subscription_succeeded";

type Question = { type: ProjectQuestionType; path: string };

/** An answer that was sent; without the answer itself when it was too big. */
type AnswerShown = Question & { filesKey: string; answer: CodeAnswerData | null };

/** The folders and files of the project or copy that was opened last, so going back to it shows them at once. */
const held = { filesKey: "", answers: shallowReactive(new Map<string, CodeAnswerData>()) };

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
export function useProjectFiles(filesKey: string | null): {
    folder: (path: string) => CodeAnswerData | undefined;
    file: (path: string) => CodeAnswerData | undefined;
    ask: (questions: Question[]) => void;
    retry: (questions: Question[]) => void;
    askUnloadable: () => void;
} {
    const waiting = new Map<string, Question>();
    let isMounted = false;

    if (filesKey !== null && held.filesKey !== filesKey) {
        held.filesKey = filesKey;
        held.answers.clear();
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

    function add(questions: Question[], extra: { again?: 1 }): void {
        if (filesKey === null) return;

        for (const question of questions) waiting.set(keyOf(question), question);

        if (isMounted) send(questions, extra);
    }

    function askWaiting(): void {
        send([...waiting.values()]);
    }

    function send(questions: Question[], extra: { again?: 1 } = {}): void {
        if (questions.length === 0) return;

        reloadProps({ only: ["isReading"], data: { ...asData(questions), ...extra }, preserveUrl: true });
    }

    function take({ filesKey: from, answer, ...question }: AnswerShown): void {
        if (from !== filesKey || question.type === "names" || question.type === "text") return;

        if (answer === null) fetch(question);
        else hold(answer);
    }

    // The server keeps a big answer for a moment.
    function fetch(question: Question): void {
        reloadProps({
            only: ["answers"],
            data: asData([question]),
            preserveUrl: true,
            onSuccess: ({ props }) => {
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
    };
}
