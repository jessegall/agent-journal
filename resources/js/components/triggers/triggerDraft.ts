import type { TriggerFormData, TriggerInputData } from "@generated/types/core";

/** What the fields of a trigger hold while a row is edited: one text, or several values, by the name of the field. */
export type TriggerDraft = Record<string, string | string[]>;

/** The draft of a saved row; empty fields for what the row leaves out. */
export function draftOf(form: TriggerFormData, row: Record<string, unknown>): TriggerDraft {
    return Object.fromEntries(form.inputs.map((input) => [input.name, draftValueOf(input, row[input.name])]));
}

/** The row to save: the key with every field that holds something, and whom it holds for. */
export function rowOfDraft(form: TriggerFormData, draft: TriggerDraft, onlyFor?: unknown): Record<string, unknown> {
    const fields = form.inputs
        .map((input) => [input.name, savedValueOf(input, draft[input.name])] as const)
        .filter(([, value]) => value.length > 0);

    return { key: form.key, ...Object.fromEntries(fields), ...(onlyFor === undefined ? {} : { onlyFor }) };
}

/** The example of the condition, made of the fields that are part of it; empty while nothing is typed. */
export function exampleOf(form: TriggerFormData, draft: TriggerDraft): string {
    return form.inputs
        .filter((input) => input.isExample)
        .map((input) => String(draft[input.name] ?? "").trim())
        .filter((value) => value !== "")
        .join(" ");
}

/** The word as the field keeps it: with its dot where each value starts with one. */
export function writtenAs(input: TriggerInputData, word: string): string {
    return input.isDotted && !word.startsWith(".") ? `.${word}` : word;
}

function draftValueOf(input: TriggerInputData, value: unknown): string | string[] {
    const list = Array.isArray(value) ? value.map(String) : [];

    if (input.type === "words" || input.type === "choice") return input.isList ? list : String(value ?? "");

    if (input.type === "tokens") return list.join(" ");

    return String(value ?? "");
}

function savedValueOf(input: TriggerInputData, value: string | string[]): string | string[] {
    if (Array.isArray(value)) return value;

    if (input.type === "tokens") return value.split(/\s+/).filter((token) => token !== "");

    return value.trim();
}
