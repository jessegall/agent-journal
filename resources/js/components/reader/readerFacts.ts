import type { RecordReaderData } from "@/generated/types/core";

/**
 * Whether a record has a state or fields to show.
 */
export function hasFactsIn(reader: RecordReaderData): boolean {
    return reader.state !== undefined || reader.fields.length > 0;
}
