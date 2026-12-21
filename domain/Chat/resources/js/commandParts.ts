/** One part of a command, whose key stays the same while the same words stand at the same place. */
export type CommandPart = { key: string; text: string };

/** How many arguments are a part of their own; what comes after them is one part, which is cut where the line ends. */
export const SINGLE_ARGUMENT_LIMIT = 5;

/**
 * The arguments of a command as the parts that roll on their own, so only the parts that differ from those of the
 * command before move.
 */
export function commandPartsOf(subject: string): CommandPart[] {
    const words = subject.split(/\s+/).filter((word) => word !== "");
    const single = words.slice(0, SINGLE_ARGUMENT_LIMIT);
    const rest = words.slice(SINGLE_ARGUMENT_LIMIT).join(" ");
    const texts = rest === "" ? single : [...single, rest];

    return texts.map((text, place) => ({ key: `${place}:${text}`, text }));
}
