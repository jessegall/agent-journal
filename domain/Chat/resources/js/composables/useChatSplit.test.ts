// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from "vitest";
import { useSidePanels } from "@library/sidePanels";
import { useChatSplit } from "./useChatSplit";

const record = { recordType: "documents.document", recordKey: "7", label: "Doc 7" };

describe("a record beside the chat", () => {
    afterEach(() => {
        useChatSplit().close();
        useSidePanels().closeAll();
    });

    it("splits a wide page and moves into a side panel with Open", () => {
        window.innerWidth = 1280;
        const split = useChatSplit();

        split.open(record);
        expect(split.shown.value).toEqual(record);

        split.toPanel();
        expect([split.shown.value, useSidePanels().panels.value.map((panel) => panel.recordKey)]).toEqual([null, ["7"]]);
    });

    it("comes as a side panel where two do not fit", () => {
        window.innerWidth = 700;
        const split = useChatSplit();

        split.open(record);

        expect([split.shown.value, useSidePanels().panels.value.length]).toEqual([null, 1]);
    });
});
