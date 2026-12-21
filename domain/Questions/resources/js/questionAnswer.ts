/**
 * The answer an agent gets: the one in own words, or what was chosen, each on a line of its own when there are several.
 */
export function answerOf(chosen: readonly string[], words: string): string {
    const choices = chosen.length > 1 ? chosen.map((label) => `- ${label}`).join("\n") : (chosen[0] ?? "");

    return words.trim() || choices;
}
