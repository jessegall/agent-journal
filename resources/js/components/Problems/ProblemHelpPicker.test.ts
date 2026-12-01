// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it } from "vitest";
import ProblemHelpPicker from "./ProblemHelpPicker.vue";

const problem = {
    id: "p1",
    version: 3,
    title: "The scheduler service stopped",
} as never;

const page = {
    readKey: "read-1",
    recipients: [
        { id: "a1", label: "Agent 1", state: "Idle", expectedSessionId: "s1" },
        { id: "a2", label: "Agent 2", state: "Working", expectedSessionId: null },
    ],
    startAccounts: [
        {
            driver: "claude-code",
            defaultModel: "opus",
            preferredDriver: null,
            accounts: [
                {
                    id: "acc-1",
                    label: "Work (Max)",
                    unavailableReason: null,
                    unavailableSentence: null,
                    expiresAt: null,
                    signInRevision: 2,
                    isDefault: true,
                },
            ],
        },
    ],
    next: null,
    previous: null,
} as never;

function picker(error = "") {
    return mount(ProblemHelpPicker, {
        attachTo: document.body,
        props: { problem, page, busy: false, error },
    });
}

function send(): HTMLButtonElement {
    return document.body.querySelector("[data-problem-send]") as HTMLButtonElement;
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("the Ask for help picker", () => {
    it("keeps Send unavailable until a recipient is chosen, then sends to it with its session", async () => {
        const view = picker();
        await view.vm.$nextTick();
        expect(send().disabled).toBe(true);

        (document.body.querySelector('input[value="a1"]') as HTMLInputElement).click();
        await view.vm.$nextTick();
        (document.body.querySelector("[data-problem-help]") as HTMLFormElement).dispatchEvent(new Event("submit"));

        expect(send().disabled).toBe(false);
        expect(view.emitted("send")?.[0]).toEqual([{ actorId: "a1", expectedSessionId: "s1" }, ""]);
    });

    it("shows the start choices only once a new agent is chosen, and asks for them", async () => {
        const view = picker();
        await view.vm.$nextTick();
        expect(document.body.querySelector("[data-start-choices]")).toBeNull();

        (document.body.querySelector('input[value="new"]') as HTMLInputElement).click();
        await view.vm.$nextTick();

        expect(document.body.querySelector("[data-start-choices]")).not.toBeNull();
        expect(view.emitted("read")?.at(-1)).toEqual([{ query: "", chooseStart: true }]);
        expect(send().textContent).toContain("Start it and send");
    });

    it("keeps the note when a refusal asks for another choice and reads the choices again", async () => {
        const view = picker();
        await view.vm.$nextTick();
        const note = document.body.querySelector("[data-problem-note]") as HTMLTextAreaElement;
        note.value = "It started after I moved the Mac.";
        note.dispatchEvent(new Event("input"));

        await view.setProps({ error: "Work (Max) is no longer signed in." });

        expect((document.body.querySelector("[data-problem-note]") as HTMLTextAreaElement).value).toBe(
            "It started after I moved the Mac.",
        );
        expect(document.body.querySelector('[role="alert"]')?.textContent).toContain("no longer signed in");
        expect(view.emitted("read")).toHaveLength(1);
    });

    it("closes on Escape and sends nothing", async () => {
        const view = picker();
        await view.vm.$nextTick();

        document.body
            .querySelector('[role="dialog"]')
            ?.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));

        expect(view.emitted("close")).toHaveLength(1);
        expect(view.emitted("send")).toBeUndefined();
    });
});
