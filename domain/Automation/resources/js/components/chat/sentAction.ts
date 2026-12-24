import type { ChatAutomationActionData } from "@generated/types/automation";

/** The key of the action that sends a message, the one that can go to another chat. */
export const SEND_MESSAGE = "chat.send_message";

/** Whether the action has every value it does not work without. */
export function isWholeAction(action: ChatAutomationActionData | undefined, input: Record<string, string>): boolean {
    if (action === undefined) return false;

    const needed = action.needsText ? [...action.required, "text"] : action.required;

    return needed.every((name) => (input[name] ?? "").trim() !== "");
}

/** The values the action is saved with: those of its own fields, or its text and the chat it goes to. */
export function sentInput(
    action: ChatAutomationActionData | undefined,
    input: Record<string, string>,
): Record<string, string> {
    const fields = action?.fields ?? [];

    if (fields.length > 0) return Object.fromEntries(fields.map(({ name }) => [name, input[name] ?? ""]));

    const to = action?.value === SEND_MESSAGE && input.to ? { to: input.to } : {};

    return { text: input.text ?? "", ...to };
}
