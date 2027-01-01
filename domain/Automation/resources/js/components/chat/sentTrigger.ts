import type { ChatAutomationData } from "@generated/types/automation";
import { ONCE, type DraftTrigger } from "../../composables/draftFields";
import { viewerZone } from "../../timeZones";

/** What an automation waits for, in the fields it is changed by. */
export function triggerFieldsOf({ trigger, source }: ChatAutomationData): DraftTrigger {
    const { type, localTime, timezone, repeat, phrase, actorId, eventKey, subject, command, target, condition } =
        trigger;
    const { everyMinutes, explanation } = trigger;

    return {
        type,
        localTime: localTime ?? undefined,
        timezone: timezone ?? undefined,
        repeat: repeat ?? undefined,
        phrase: phrase ?? undefined,
        actorId: actorId ?? undefined,
        source: source?.value,
        key: eventKey ?? undefined,
        subject: subject ?? undefined,
        condition: eventKey ? (condition ?? undefined) : undefined,
        command: command ?? undefined,
        target: target ?? undefined,
        everyMinutes,
        explanation,
    };
}

/** Whether everything its type needs is there. */
export function isWholeTrigger({ type, localTime, repeat, phrase, key, command, target }: DraftTrigger): boolean {
    switch (type) {
        case "time":
            return Boolean(localTime) && (repeat?.type !== "chosen_days" || Boolean(repeat.days?.length));
        case "said":
            return Boolean(phrase?.trim());
        case "event":
            return Boolean(key);
        case "check":
            return Boolean(command?.trim()) && Boolean(target);
        default:
            return false;
    }
}

/** The trigger as it is saved, with the values of its own type only. */
export function sentTrigger(trigger: DraftTrigger) {
    const { type, localTime, timezone = viewerZone(), phrase, actorId = null, key, subject = null, source } = trigger;
    const { command, target, everyMinutes = 0, explanation = "", condition = {} } = trigger;
    const listening = source ? { source } : {};

    switch (type) {
        case "said":
            return { type, phrase, actorId, ...listening };
        case "event":
            return { type, key, subject, condition, ...listening };
        case "check":
            return { type, command, target, everyMinutes, explanation };
        default:
            return { type: "time" as const, localTime, timezone, repeat: { ...ONCE, ...trigger.repeat } };
    }
}
