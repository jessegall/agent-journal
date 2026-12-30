import { describe, expect, it } from "vitest";
import { shownRecordOf, type RecordParts } from "@components/reader/shownRecord";
import type { ReaderAdditionData, RecordReaderData } from "@/generated/types/core";

const reader = {
    title: "Fix the socket",
    fields: [{ label: "Added" }],
    sections: [],
    settings: [],
    pills: [{ title: "Decided" }],
    menu: null,
} as unknown as RecordReaderData;

const nothing: ReaderAdditionData = { fields: [], sections: [], pills: [], leadingActions: [] };

describe("shownRecordOf", () => {
    it("puts what each part holds behind what the record says of itself", () => {
        const parts = {
            recordSettings: [{ title: "Priority" }],
            recordActions: { actions: [{ label: "Start" }], forms: [] },
            recordOwners: { ...nothing, pills: [{ title: "Shared" }], leadingActions: [{ label: "Hand over" }] },
            recordAdditions: { ...nothing, fields: [{ label: "Assignee" }], subtitle: "Waits for its terminal" },
            recordMarks: [{ component: { path: "tags" } }],
            recordComments: { ...nothing, sectionPart: { actionKey: "comment" } },
        } as unknown as RecordParts;

        const shown = shownRecordOf(reader, parts);

        expect(shown.fields.map((field) => field.label)).toEqual(["Added", "Assignee"]);
        expect(shown.pills.map((pill) => pill.title)).toEqual(["Decided", "Shared"]);
        expect(shown.leadingActions.map((action) => action.label)).toEqual(["Hand over", "Start"]);
        expect(shown.settings).toHaveLength(1);
        expect(shown.titleExtensions).toHaveLength(1);
        expect(shown.subtitle).toBe("Waits for its terminal");
        expect(shown.sectionPart?.actionKey).toBe("comment");
        expect(shown.textPart).toBeUndefined();
    });

    it("shows a record without parts, such as a file, with the actions of the menu it holds", () => {
        const page = { label: "Download" };
        const menu = { groups: [{ key: "primary", items: [{ action: { type: "page", page } }] }] };
        const shown = shownRecordOf({ ...reader, menu } as unknown as RecordReaderData, {});

        expect(shown.leadingActions).toEqual([page]);
        expect(shown.titleExtensions).toEqual([]);
    });
});
