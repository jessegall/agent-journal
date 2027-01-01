import type {
    AutomationDraftData,
    ChangePermission,
    ChatAutomationTriggerData,
    Limit,
    RepeatData,
    TriggerType,
} from "@generated/types/automation";

/** A time that comes once, and what every other one starts from. */
export const ONCE: RepeatData = {
    type: "once",
    hours: 1,
    minutes: 15,
    days: [],
    missedTimes: "only-last",
    until: null,
};

/** The fields of a trigger a draft can hold, each left out while it is not known. */
export type DraftTrigger = {
    type?: TriggerType;
    localTime?: string;
    timezone?: string;
    repeat?: Partial<RepeatData>;
    phrase?: string;
    actorId?: string;
    source?: string;
    key?: string;
    subject?: string;
    condition?: ChatAutomationTriggerData["condition"];
    target?: string;
    command?: string;
    everyMinutes?: number;
    explanation?: string;
};

/** What is known of a draft, in the names the server keeps it by. */
export type DraftFields = {
    title?: string;
    limit?: Limit;
    trigger?: DraftTrigger;
    action?: DraftAction;
    integrations?: Record<string, { changes?: ChangePermission }>;
};

/** What an automation does, with the values it works with. */
export type DraftAction = { key?: string; input?: Record<string, string> };

/** The fields of a trigger that change; null forgets one. */
export type TriggerChange = {
    [Field in Exclude<keyof DraftTrigger, "repeat">]?: DraftTrigger[Field] | null;
} & { repeat?: Partial<RepeatData> | null };

/** The values of an action that change; null forgets one. */
export type ActionChange = { key?: string | null; input?: Record<string, string | null> };

/** The integrations that are added or change, by their reference; null takes one away. */
export type IntegrationsChange = Record<string, { changes?: ChangePermission } | null>;

/** The fields among those that change; null forgets one. */
export type DraftChange = {
    title?: string | null;
    limit?: Limit | null;
    trigger?: TriggerChange;
    action?: ActionChange;
    integrations?: IntegrationsChange;
};

type Fields = Record<string, unknown>;

/** What the server knows of the draft. */
export function fieldsOf(draft: AutomationDraftData): DraftFields {
    const { eventKey, ...trigger } = draft.trigger;

    return {
        title: draft.title,
        limit: draft.limit,
        trigger: known({ ...trigger, key: eventKey }),
        action: known({ key: draft.actionKey, input: draft.actionInput }),
        integrations: Object.fromEntries(draft.integrations.map(({ key, changes }) => [key, { changes }])),
    };
}

/** The fields with the change in them, level by level, as the server merges them. A list takes the place of a list. */
export function merged<Whole extends object>(fields: Whole, change: object): Whole {
    const result: Fields = { ...(fields as Fields) };

    for (const [name, value] of Object.entries(change)) {
        if (value === null) delete result[name];
        else result[name] = mergedValue(result[name], value);
    }

    return result as Whole;
}

/** The value with the change in it: a group keeps its other fields, anything else is replaced. */
function mergedValue(before: unknown, change: unknown): unknown {
    if (!isGroup(change)) return change;

    return merged(isGroup(before) ? before : {}, change);
}

/** Two changes as one, where a field that is forgotten stays in it, so that the server forgets it too. */
export function joined(first: DraftChange, second: DraftChange): DraftChange {
    return joinedGroups(first as Fields, second as Fields) as DraftChange;
}

/** The change that makes the second out of the first: a field that is only in the first is forgotten. */
export function changeBetween(first: object, second: object): DraftChange {
    return groupChange(first as Fields, second as Fields) as DraftChange;
}

function groupChange(first: Fields, second: Fields): Fields {
    const change: Fields = {};

    for (const name of new Set([...Object.keys(first), ...Object.keys(second)])) {
        const before = first[name];
        const after = second[name];

        if (isGroup(before) && isGroup(after)) change[name] = groupChange(before, after);
        else if (before !== after) change[name] = after ?? null;
    }

    return change;
}

function joinedGroups(first: Fields, second: Fields): Fields {
    const result: Fields = { ...first };

    for (const [name, value] of Object.entries(second)) {
        const before = result[name];
        result[name] = isGroup(value) && isGroup(before) ? joinedGroups(before, value) : value;
    }

    return result;
}

function isGroup(value: unknown): value is Fields {
    return typeof value === "object" && value !== null && !Array.isArray(value);
}

function known<Group extends object>(group: Group): { [Field in keyof Group]?: NonNullable<Group[Field]> } {
    const entries = Object.entries(group).filter(([, value]) => value !== null && value !== "");

    return Object.fromEntries(entries) as { [Field in keyof Group]?: NonNullable<Group[Field]> };
}
