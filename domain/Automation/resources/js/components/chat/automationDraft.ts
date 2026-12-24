import type { RepeatData, AutomationOfferData } from "@generated/types/automation";
import type { TriggerValues } from "./triggerValues";

/** What an automation can do in a chat, and whose words it can wait for. */
type Choices = Pick<AutomationOfferData, "actions" | "speakers">;

/** The fields supplied by one explicit automation suggestion. */
export type AutomationDraft = {
    trigger: Partial<TriggerValues> & Pick<TriggerValues, "type">;
    title: string;
    repeat?: RepeatData;
    actionKey?: string;
    text?: string;
};

const DAYS = ["monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday"];
const WEEKLY = /^every ([a-z]+) at ([01]\d|2[0-3]):([0-5]\d),\s+(.+)$/i;
const SAID = /^when (.+?) says ("[^"]+"|“[^”]+”|[^,"“”]+),\s+(.+)$/i;
const NOTICE = "notifications.create";
const SEND = "chat.send_message";

export const ONCE: RepeatData = { type: "once", hours: 1, days: [], missedTimes: "only-last", until: null };

/** The explicit schedule or phrase and action in the complete sentence. */
export function suggestionOf(body: string, choices: AutomationOfferData, now = new Date()): AutomationDraft | null {
    const text = body.trim();

    if (text.includes("\n") || containsInsertedText(text)) return null;

    const weekly = WEEKLY.exec(text);
    if (weekly) {
        const [, day, hour, minute, words] = weekly;
        const weekday = DAYS.indexOf(day.toLowerCase()) + 1;
        const action = actionOf(words, choices.actions);

        if (weekday === 0 || action === null) return null;

        return {
            ...action,
            title: action.text.slice(0, 120) || text.slice(0, 120),
            trigger: { type: "time", localTime: nextLocalTime(weekday, hour, minute, now) },
            repeat: { ...ONCE, type: "chosen_days", days: [weekday] },
        };
    }

    const said = SAID.exec(text);
    if (!said) return null;

    const [, speaker, phrase, words] = said;
    const actorId = speakerOf(speaker, choices);
    const action = actionOf(words, choices.actions);
    const draft = saidDraft(unquote(phrase), actorId ?? null);

    return actorId === undefined || action === null || draft === null ? null : { ...draft, ...action };
}

/** An exact selection that fits the phrase field and contains ordinary written words. */
export function saidDraft(phrase: string, actorId: string | null): AutomationDraft | null {
    const words = phrase.trim();

    if ([...words].length > 80 || !/[\p{L}\p{N}]/u.test(words) || containsInsertedText(words)) return null;

    return { trigger: { type: "said", phrase: words, actorId }, title: words };
}

/** A named speaker must identify exactly one member. */
function speakerOf(name: string, choices: Choices): string | null | undefined {
    const given = name.trim().toLowerCase();
    if (given === "someone" || given === "anyone") return null;

    const matching = choices.speakers.filter(({ label }) => label.toLowerCase() === given);

    return matching.length === 1 ? matching[0].value : undefined;
}

/**
 * A supported action with an explicit destination. "Tell me what we shipped" is a request, which goes to the agent of the
 * chat as it stands, since only an answer tells anything.
 */
function actionOf(sentence: string, available: string[]): { actionKey: string; text: string } | null {
    const notice = /^notify me(?:\s*:\s*(.+))?$/i.exec(sentence);
    if (notice && available.includes(NOTICE)) {
        return { actionKey: NOTICE, text: capitalised(unquote(notice[1] ?? "")) };
    }

    if (/^tell me\s+\S/i.test(sentence) && available.includes(SEND)) {
        return { actionKey: SEND, text: capitalised(sentence.trim()) };
    }

    const send = /^send\s+("[^"]+"|“[^”]+”)$/i.exec(sentence);

    return send && available.includes(SEND) ? { actionKey: SEND, text: unquote(send[1]) } : null;
}

/** The text inside a pair of straight or curly double quotes, when given. */
function unquote(words: string): string {
    const text = words.trim();
    const quoted = /^(?:"([^"]+)"|“([^”]+)”)$/.exec(text);

    return quoted ? (quoted[1] ?? quoted[2]).trim() : text;
}

/** The text with a capital first, as it stands on its own. */
function capitalised(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** Whether the text includes a record token that the draft should never copy. */
function containsInsertedText(text: string): boolean {
    return /\[\[\w+:/u.test(text);
}

/** The next occurrence of the chosen weekday at the requested time in the browser's zone. */
function nextLocalTime(weekday: number, hour: string, minute: string, now: Date): string {
    const date = new Date(now);
    const offset = (weekday - now.getDay() + 7) % 7;
    date.setDate(now.getDate() + offset);
    date.setHours(Number(hour), Number(minute), 0, 0);

    if (date <= now) date.setDate(date.getDate() + 7);

    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");

    return `${date.getFullYear()}-${month}-${day}T${hour}:${minute}`;
}
