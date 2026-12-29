import { reactive } from "vue";
import type { QuestionAnswerData } from "@generated/types/questions";

const MOST_BUTTONS = 3;
const LONGEST_BUTTON = 24;

/**
 * The words typed for each question and not sent, by where they are sent: every card of a question shows the same ones.
 */
export const typedAnswers = reactive(new Map<string, string>());

/**
 * Whether one press answers the question: it takes one of a few short choices that need no more words.
 */
export function isPressed({ choices, takesSeveral }: Pick<QuestionAnswerData, "choices" | "takesSeveral">): boolean {
    if (takesSeveral || choices.length === 0 || choices.length > MOST_BUTTONS) return false;

    return choices.every(({ label, note }) => !note && label.length <= LONGEST_BUTTON);
}

/**
 * The answer an agent gets: the one in own words, or what was chosen, each on a line of its own when there are several.
 */
export function answerOf(chosen: readonly string[], words: string): string {
    const choices = chosen.length > 1 ? chosen.map((label) => `- ${label}`).join("\n") : (chosen[0] ?? "");

    return words.trim() || choices;
}

/**
 * The choices an answer names, none for one in own words.
 */
export function chosenIn({ answer, choices }: Pick<QuestionAnswerData, "answer" | "choices">): string[] {
    const labels = choices.map(({ label }) => label);

    if (answer !== null && labels.includes(answer)) return [answer];

    return labels.filter((label) => answer?.split("\n").includes(`- ${label}`));
}
