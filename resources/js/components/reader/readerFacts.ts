import type { RecordReaderData } from "@/generated/types/core";

/**
 * Whether a record has an outline, fields or sections to show in its column of facts.
 */
export function hasFactsIn(reader: RecordReaderData): boolean {
    return (
        reader.outline !== undefined ||
        reader.settings.length > 0 ||
        reader.fields.length > 0 ||
        reader.factSections.length > 0
    );
}
