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
    source: string;
};

/** The values a form starts from, those of the automation it changes or those of a new one. */
export function triggerValues(trigger?: ChatAutomationTriggerData): TriggerValues {
    return {
        type: trigger?.type ?? "time",
        localTime: trigger?.localTime ?? "",
        timezone: trigger?.timezone ?? viewerZone(),
        phrase: trigger?.phrase ?? "",
        actorId: trigger?.actorId ?? null,
        source: "",
    };
}

/** Whether everything its type needs was chosen. */
export function isWholeTrigger({ type, localTime, phrase }: TriggerValues): boolean {
    return type === "time" ? localTime !== "" : phrase.trim() !== "";
}

/** The trigger as it is saved, with the values of its own type only. */
export function sentTrigger({ type, localTime, timezone, phrase, actorId, source }: TriggerValues, repeat: RepeatData) {
    return type === "time"
        ? { type, localTime, timezone, repeat }
        : { type, phrase, actorId, ...(source ? { source } : {}) };
}
