import type { RepeatData, TriggerType } from "@generated/types/automation";
import type { ChatAutomationTriggerData } from "@generated/types/chat";
import { viewerZone } from "../../timeZones";

/** What the form of an automation holds of its trigger: the values of both types, so nothing typed is lost by looking. */
export type TriggerValues = {
    type: TriggerType;
    localTime: string;
    timezone: string;
    phrase: string;
    actorId: string | null;
    eventKey: string;
    subject: string | null;
    source: string;
    command: string;
    target: string;
    everyMinutes: number;
    explanation: string;
};

/** The values a form starts from, those of the automation it changes or those of a new one. */
export function triggerValues(trigger?: ChatAutomationTriggerData): TriggerValues {
    return {
        type: trigger?.type ?? "time",
        localTime: trigger?.localTime ?? "",
        timezone: trigger?.timezone ?? viewerZone(),
        phrase: trigger?.phrase ?? "",
        actorId: trigger?.actorId ?? null,
        eventKey: trigger?.eventKey ?? "",
        subject: trigger?.subject ?? null,
        source: "",
        command: trigger?.command ?? "",
        target: trigger?.target ?? "",
        everyMinutes: trigger?.everyMinutes ?? 0,
        explanation: trigger?.explanation ?? "",
    };
}

/** Whether everything its type needs was chosen. */
export function isWholeTrigger({
    type,
    localTime,
    phrase,
    eventKey,
    command,
    target,
    everyMinutes,
}: TriggerValues): boolean {
    switch (type) {
        case "time":
            return localTime !== "";
        case "said":
            return phrase.trim() !== "";
        case "event":
            return eventKey !== "";
        case "check":
            return command.trim() !== "" && target !== "" && everyMinutes >= 0 && everyMinutes <= 525600;
    }
}

/** The trigger as it is saved, with the values of its own type only. */
export function sentTrigger(values: TriggerValues, repeat: RepeatData) {
    const {
        type,
        localTime,
        timezone,
        phrase,
        actorId,
        eventKey,
        subject,
        source,
        command,
        target,
        everyMinutes,
        explanation,
    } = values;
    const listening = source ? { source } : {};

    switch (type) {
        case "time":
            return { type, localTime, timezone, repeat };
        case "said":
            return { type, phrase, actorId, ...listening };
        case "event":
            return { type, key: eventKey, subject, ...listening };
        case "check":
            return { type, command, target, everyMinutes, explanation };
    }
}
