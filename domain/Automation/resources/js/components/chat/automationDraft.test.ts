import { describe, expect, it } from "vitest";
import type { AutomationOfferData } from "@generated/types/automation";
import { suggestionOf } from "./automationDraft";

const NOW = new Date(2026, 11, 24, 12, 0);

const choices = {
    actions: ["notifications.create", "chat.send_message"],
    speakers: [{ value: "01ada", label: "Ada" }],
} as AutomationOfferData;

describe("the automation a sentence suggests", () => {
    it("sends a request to the agent of the chat, which can answer it", () => {
        const draft = suggestionOf("Every Friday at 16:00, tell me what we shipped", choices, NOW);

        expect(draft).toMatchObject({
            action: { key: "chat.send_message", input: { text: "Tell me what we shipped" } },
            trigger: {
                type: "time",
                localTime: "2026-12-25T16:00",
                repeat: { type: "chosen_days", days: [5] },
            },
        });
    });

    it("makes a notification only when the sentence asks for one", () => {
        const draft = suggestionOf("When Ada says done, notify me: the build is ready", choices, NOW);

        expect(draft).toMatchObject({
            action: { key: "notifications.create", input: { text: "The build is ready" } },
            trigger: { type: "said", phrase: "done", actorId: "01ada" },
        });
    });

    it("suggests no request where the chat cannot send one", () => {
        const withoutSending = { ...choices, actions: ["notifications.create"] };

        expect(suggestionOf("Every Friday at 16:00, tell me what we shipped", withoutSending, NOW)).toBeNull();
    });
});
