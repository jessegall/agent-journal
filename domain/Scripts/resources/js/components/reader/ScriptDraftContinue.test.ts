// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ScriptDraftContinue from "./ScriptDraftContinue.vue";
import { keepDraft, NEW_SCRIPT } from "../../scriptDrafts";

const viewer = vi.hoisted(() => ({ id: "ann" }));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { viewer: { id: viewer.id, type: "user" } } }),
    router: { remember: () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const ANN = { viewer: "ann", authority: "user" };

describe("ScriptDraftContinue", () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it("shows nothing while the browser holds no new script", () => {
        expect(mount(ScriptDraftContinue).find("[data-script-draft-continue]").exists()).toBe(false);
    });

    it("offers to go on with the new script the browser holds, by its name", () => {
        keepDraft(ANN, NEW_SCRIPT, "ON StopRequested AS hook", "", "Greeting");

        const offer = mount(ScriptDraftContinue).find("[data-script-draft-continue]");

        expect(offer.exists()).toBe(true);
        expect(offer.text()).toContain("Greeting");
    });

    it("shows nothing of a new script another viewer typed", () => {
        keepDraft({ viewer: "bob", authority: "user" }, NEW_SCRIPT, "ON StopRequested AS hook", "", "Greeting");

        expect(mount(ScriptDraftContinue).find("[data-script-draft-continue]").exists()).toBe(false);
    });
});
