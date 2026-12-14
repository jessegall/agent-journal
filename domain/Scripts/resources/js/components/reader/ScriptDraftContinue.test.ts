// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it } from "vitest";
import ScriptDraftContinue from "./ScriptDraftContinue.vue";
import { keepDraft, NEW_SCRIPT } from "../../scriptDrafts";

describe("ScriptDraftContinue", () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it("shows nothing while the browser holds no new script", () => {
        expect(mount(ScriptDraftContinue).find("[data-script-draft-continue]").exists()).toBe(false);
    });

    it("offers to go on with the new script the browser holds, by its name", () => {
        keepDraft(NEW_SCRIPT, "ON StopRequested", "", "Greeting");

        const offer = mount(ScriptDraftContinue).find("[data-script-draft-continue]");

        expect(offer.exists()).toBe(true);
        expect(offer.text()).toContain("Greeting");
    });
});
