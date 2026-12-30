import { describe, expect, it } from "vitest";
import { shownFieldsOf, titleLineOf } from "@components/reader/readerFacts";
import { dateTime } from "@shared/format";
import type { ReaderFieldData } from "@/generated/types/core";
import type { ShownRecord } from "@components/reader/shownRecord";

const MADE_AT = "2026-12-12T09:05:00Z";
const CHANGED_AT = "2026-12-24T13:20:00Z";

const field = (label: string, value: string, isTime = false): ReaderFieldData => ({
    label,
    value,
    isTime,
    isCopyable: false,
});

function readerWith(titleLine?: string[]): ShownRecord {
    const fields = [
        field("Project", "Webshop"),
        field("Added by", "Wren"),
        field("Added", MADE_AT, true),
        field("Changed", CHANGED_AT, true),
    ];

    return { title: "Address", fields, titleLine } as ShownRecord;
}

describe("the fields of a small reader", () => {
    it("names the times under the title and lists the others", () => {
        const reader = readerWith();

        expect(titleLineOf(reader)).toBe(`Added ${dateTime(MADE_AT)} · Changed ${dateTime(CHANGED_AT)}`);
        expect(shownFieldsOf(reader).map(({ label }) => label)).toEqual(["Project", "Added by"]);
    });

    it("names only the ones the record chose, and lists none", () => {
        const reader = readerWith(["Project", "Changed"]);

        expect(titleLineOf(reader)).toBe(`Webshop · Changed ${dateTime(CHANGED_AT)}`);
        expect(shownFieldsOf(reader)).toEqual([]);
    });
});
