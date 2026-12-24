import type { AutomationDraftData, Limit, RepeatData, TriggerType } from "@generated/types/automation";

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
    action?: { key?: string; input?: Record<string, string> };
};

/** The fields among those that change; null forgets one. */
export type DraftChange = {
    title?: string | null;
    limit?: Limit | null;
    trigger?: { [Field in keyof DraftTrigger]?: DraftTrigger[Field] | null };
    action?: { key?: string | null; input?: Record<string, string | null> };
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
    };
}

/** The fields with the change in them, level by level, as the server merges them. A list takes the place of a list. */
export function merged<Whole extends object>(fields: Whole, change: object): Whole {
    const result: Fields = { ...(fields as Fields) };

    for (const [name, value] of Object.entries(change)) {
        if (value === null) delete result[name];
        else result[name] = isGroup(value) ? merged(isGroup(result[name]) ? result[name] : {}, value) : value;
    }

    return result as Whole;
}

/** Two changes as one, where a field that is forgotten stays in it, so that the server forgets it too. */
export function joined(first: DraftChange, second: DraftChange): DraftChange {
    return joinedGroups(first as Fields, second as Fields) as DraftChange;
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
