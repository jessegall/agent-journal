// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import StopConfirmation from "./StopConfirmation.vue";

function confirmationOf(isWorking: boolean, isPending = false, refusal: string | null = null) {
    return mount(StopConfirmation, {
        props: { agentName: "Agent 1", isWorking, isPending, refusal },
        attachTo: document.body,
    });
}

describe("StopConfirmation", () => {
    it("names the agent, and says it stops the work only while the agent works", () => {
        confirmationOf(false);
        expect(document.body.textContent).toContain("End Agent 1's session?");
        expect(document.body.textContent).not.toContain("is working");
        document.body.innerHTML = "";

        confirmationOf(true);
        expect(document.body.textContent).toContain("Agent 1 is working; this stops it.");
        document.body.innerHTML = "";
    });

    it("focuses Cancel first and shows Ending with both buttons held while it ends", async () => {
        const asked = confirmationOf(false);
        await asked.vm.$nextTick();
        expect(document.activeElement?.hasAttribute("data-cancel-end")).toBe(true);
        document.body.innerHTML = "";

        confirmationOf(false, true);
        expect(document.querySelector("[data-cancel-end]")?.hasAttribute("disabled")).toBe(true);
        expect(document.querySelector("[data-confirm-end]")?.textContent).toContain("Ending…");
        document.body.innerHTML = "";
    });

    it("shows a refused end in red inside the dialog", () => {
        confirmationOf(false, false, "The session already ended.");

        expect(document.querySelector('[role="alert"]')?.textContent).toBe("The session already ended.");
        document.body.innerHTML = "";
    });
});
