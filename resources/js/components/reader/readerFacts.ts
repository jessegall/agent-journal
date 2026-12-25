import { dateTime } from "@shared/format";
import type { ReaderFieldData, RecordReaderData } from "@/generated/types/core";

/** The look of a button in the row under the title of a small reader. */
export const READER_BUTTON =
    "inline-flex h-7 items-center gap-1.5 rounded-button border border-border-2 bg-bg px-2.5 text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-8";

/**
 * Whether a record has an outline, fields, sections or what a domain lists to show in its column of facts.
 */
export function hasFactsIn(reader: RecordReaderData): boolean {
    return (
        reader.outline !== undefined ||
        reader.pills.length > 0 ||
        reader.settings.length > 0 ||
        reader.fields.length > 0 ||
        reader.factSections.length > 0 ||
        reader.textPart !== undefined
    );
}

/**
 * The line a small reader has under its title: the fields the record chose, or else its times.
 */
export function titleLineOf(reader: RecordReaderData): string {
    return reader.fields
        .filter((field) => reader.titleLine?.includes(field.label) ?? field.isTime)
        .map((field) => (field.isTime ? `${field.label} ${dateTime(field.value)}` : field.value))
        .join(" · ");
}

/**
 * The fields a small reader lists apart; none for a record that chose the ones for the line under its title.
 */
export function shownFieldsOf(reader: RecordReaderData): ReaderFieldData[] {
    if (reader.titleLine) return [];

    return reader.fields.filter((field) => !field.isTime);
}
