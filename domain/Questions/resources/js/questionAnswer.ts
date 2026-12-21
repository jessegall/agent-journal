/**
 * The answer an agent gets: what was chosen, each on a line of its own when there are several, and what was added in own
 * words below it.
 */
export function answerOf(chosen: readonly string[], words: string): string {
    const choices = chosen.length > 1 ? chosen.map((label) => `- ${label}`).join("\n") : (chosen[0] ?? "");

    return [choices, words.trim()].filter((part) => part !== "").join("\n\n");
}
