/**
 * Whether the key was pressed by itself, with no Control, Command or Option held, so a letter acts as a shortcut.
 */
export function isPlainKey(event: KeyboardEvent, key: string): boolean {
    return event.key.toLowerCase() === key && !event.ctrlKey && !event.metaKey && !event.altKey;
}

/**
 * What a line of a text view answers to its keys: Up and Down step to the line before or after, with Shift to extend
 * the selection, and a plain c comments on it.
 */
export type LineKeyAnswers = {
    step: (direction: -1 | 1, extend: boolean) => void;
    comment: () => void;
};

/**
 * Answers a key pressed on a line of a text view: an arrow steps, c comments, any other key is left alone.
 */
export function answerLineKey(event: KeyboardEvent, answers: LineKeyAnswers): void {
    const direction = ({ ArrowUp: -1, ArrowDown: 1 } as const)[event.key as "ArrowUp" | "ArrowDown"];

    if (direction !== undefined) {
        event.preventDefault();
        answers.step(direction, event.shiftKey);

        return;
    }

    if (isPlainKey(event, "c")) {
        event.preventDefault();
        answers.comment();
    }
}
