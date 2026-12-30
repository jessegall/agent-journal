import { MENU_BUTTON_LOOKS } from "@components/menu/menuButtonLooks";
import { dateTime } from "@shared/format";
import type { ReaderFieldData } from "@/generated/types/core";
import type { ShownRecord } from "@components/reader/shownRecord";

/** The look of a button in the row under the title of a small reader. */
export const READER_BUTTON = MENU_BUTTON_LOOKS.bordered;

/**
 * Whether a record has an outline, fields, sections or what a domain lists to show in its column of facts.
 */
export function hasFactsIn(reader: ShownRecord): boolean {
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
 * Whether the facts of a record can stand in a column beside its text; one that folds them has them below it.
 */
export function hasColumnIn(reader: ShownRecord): boolean {
    return hasFactsIn(reader) && !reader.foldedFacts;
}

/**
 * The line a small reader has under its title: the fields the record chose, or else its times.
 */
export function titleLineOf(reader: ShownRecord): string {
    return reader.fields
        .filter((field) => reader.titleLine?.includes(field.label) ?? field.isTime)
        .map((field) => (field.isTime ? `${field.label} ${dateTime(field.value)}` : field.value))
        .join(" · ");
}

/**
 * What a reader whose details are hidden says of its fields under the title: the ones the record chose for that line, or
 * else the first that is no time and no text to copy, such as who has a task.
 */
export function glanceOf(reader: ShownRecord): string {
    if (reader.titleLine) return titleLineOf(reader);

    return reader.fields.find((field) => !field.isTime && !field.isCopyable)?.value ?? "";
}

/**
 * Whether a record with a column of details still has something to say under its title once they are hidden.
 */
export function hasGlanceIn(reader: ShownRecord): boolean {
    return (
        hasColumnIn(reader) && (reader.settings.length > 0 || reader.textPart !== undefined || glanceOf(reader) !== "")
    );
}

/**
 * The fields a small reader lists apart; none for a record that chose the ones for the line under its title.
 */
export function shownFieldsOf(reader: ShownRecord): ReaderFieldData[] {
    if (reader.titleLine) return [];

    return reader.fields.filter((field) => !field.isTime);
}
