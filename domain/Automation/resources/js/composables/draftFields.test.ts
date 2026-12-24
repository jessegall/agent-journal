import { describe, expect, it } from "vitest";
import type { AutomationDraftData } from "@generated/types/automation";
import { changeBetween, fieldsOf, joined, merged, type DraftFields } from "./draftFields";

describe("the fields of a draft", () => {
    it("reads only what is known, by the names the server keeps", () => {
        const draft = {
            title: "Stand-up",
            limit: "none",
            trigger: { type: "event", eventKey: "tasks.task_completed", phrase: null, localTime: null },
            actionKey: "chat.send_message",
            actionInput: { text: "Good morning" },
            integrations: [{ key: "account:a1", name: "Sentry", changes: "ask" }],
        } as unknown as AutomationDraftData;

        expect(fieldsOf(draft)).toEqual({
            title: "Stand-up",
            limit: "none",
            trigger: { type: "event", key: "tasks.task_completed" },
            action: { key: "chat.send_message", input: { text: "Good morning" } },
            integrations: { "account:a1": { changes: "ask" } },
        });
    });

    it("changes one field and leaves the others", () => {
        const fields: DraftFields = { title: "Stand-up", trigger: { type: "said", phrase: "stuck" } };

        expect(merged(fields, { trigger: { phrase: "done" } })).toEqual({
            title: "Stand-up",
            trigger: { type: "said", phrase: "done" },
        });
    });

    it("forgets a field that is null and replaces a list", () => {
        const fields: DraftFields = { title: "Stand-up", trigger: { repeat: { type: "chosen_days", days: [1, 2] } } };

        expect(merged(fields, { title: null, trigger: { repeat: { days: [5] } } })).toEqual({
            trigger: { repeat: { type: "chosen_days", days: [5] } },
        });
    });

    it("finds the change that puts fields back", () => {
        const now = { trigger: { type: "said", phrase: "done", actorId: "u1" } };
        const before = { trigger: { type: "said", phrase: "stuck" } };

        expect(changeBetween(now, before)).toEqual({ trigger: { phrase: "stuck", actorId: null } });
    });

    it("keeps a forgotten field in the change that is sent", () => {
        expect(joined({ title: null, trigger: { phrase: "stuck" } }, { trigger: { actorId: null } })).toEqual({
            title: null,
            trigger: { phrase: "stuck", actorId: null },
        });
    });
});
