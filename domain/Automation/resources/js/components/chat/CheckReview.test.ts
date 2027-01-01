// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ChatAutomationTriggerData } from "@generated/types/automation";
import CheckReview from "./CheckReview.vue";
import { translate } from "@shared/translate";

function reviewOf(trigger: Partial<ChatAutomationTriggerData>) {
    const check = {
        explanation: "Looks whether the server is well. Changes nothing.\n- the disk is not full",
        shownCommand: "printf 'Server key' > /tmp/key && ssh server 'df; uptime'",
        secretNames: ["Server key"],
        targetName: "Wout Madison",
        runsAsAgent: true,
        ...trigger,
    } as ChatAutomationTriggerData;

    return mount(CheckReview, { props: { trigger: check, interval: "Every 60 min" } });
}

describe("CheckReview", () => {
    it("says what a check does, where, how often and with which secret, before the command", async () => {
        const review = reviewOf({});

        expect(review.get("[data-check-explanation]").text()).toContain("the disk is not full");
        expect(review.get("dl").text()).toBe(
            `Runs asWout Madison${translate("automation.frontend.check.runs")}Every 60 minSecretsServer key`,
        );
        expect(review.find("[data-saved-check-command]").exists()).toBe(false);

        await review.get("[data-check-command-toggle]").trigger("click");

        expect(review.get("[data-saved-check-command]").text()).toBe(
            "printf 'Server key' > /tmp/key &&\nssh server 'df;\nuptime'",
        );
    });

    it("shows the command at once when nobody explained it", () => {
        const review = reviewOf({ explanation: "" });

        expect(review.get("[data-check-explanation]").text()).toBe(
            translate("automation.frontend.check.explained_by_nobody"),
        );
        expect(review.find("[data-saved-check-command]").exists()).toBe(true);
    });

    it("says that scripts it runs may change", () => {
        expect(reviewOf({}).get("[data-check-scripts]").text()).toBe(
            translate("automation.frontend.check.scripts_change"),
        );
    });
});
