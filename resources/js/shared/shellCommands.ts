import type { StreamParser } from "@codemirror/language";
import { shell } from "@codemirror/legacy-modes/mode/shell";

type ShellState = {
    /** What the grammar of the shell keeps: the texts and the heredocs it stands in. */
    shell: { tokens: unknown[] };
    /** Whether the next word is a command, as at the start of a line and after a pipe. */
    isCommandNext: boolean;
    /** Whether the line before ended with a backslash, so this one goes on with it. */
    isContinued: boolean;
};

const COMMAND = /^[\w./~][\w./~:-]*(?![\w./~:=-])/;
const VARIABLE = /^\w+=[^\s"'`$]*(?=\s)/;
const SEPARATOR = /^(&&|\|\|?|;)/;

/**
 * The grammar of a shell, which also marks the command of each line apart from the words behind it.
 */
export const shellCommands: StreamParser<ShellState> = {
    ...shell,
    startState: () => ({ shell: { tokens: [] }, isCommandNext: true, isContinued: false }),
    copyState: (state) => ({ ...state, shell: { tokens: [...state.shell.tokens] } }),
    token(stream, state) {
        if (stream.sol()) {
            state.isCommandNext = !state.isContinued;
            state.isContinued = stream.string.endsWith("\\");
        }

        if (state.shell.tokens.length > 0) return shell.token(stream, state.shell);
        if (stream.eatSpace()) return null;

        if (stream.match(SEPARATOR)) {
            state.isCommandNext = true;

            return "operator";
        }

        if (state.isCommandNext && stream.match(VARIABLE)) return null;

        const isCommand = state.isCommandNext && stream.match(COMMAND) !== null;

        state.isCommandNext = false;

        return isCommand ? "keyword" : shell.token(stream, state.shell);
    },
};
