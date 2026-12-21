import type { ReaderFieldData, RecordReaderData } from "@/generated/types/core";

/**
 * Whether a record has an outline, fields, sections or what a domain lists to show in its column of facts.
 */
export function hasFactsIn(reader: RecordReaderData): boolean {
    return (
        reader.outline !== undefined ||
        reader.settings.length > 0 ||
        reader.fields.length > 0 ||
        reader.factSections.length > 0 ||
        reader.textPart !== undefined
    );
}

/**
 * The fields a narrow reader lists apart: the times stand in the line under its title.
 */
export function shownFieldsOf(reader: RecordReaderData): ReaderFieldData[] {
    return reader.fields.filter((field) => !field.isTime);
}
