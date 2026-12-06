import { describe, expect, it } from "vitest";
import { useProjectChoices } from "./useProjectChoices";

describe("agent project choices", () => {
    it("keeps one mode per project and chooses a new main project when the current one is turned off", () => {
        const choices = useProjectChoices([{ projectId: "manual", mode: "direct" }], "manual");
        choices.setMode("library", "worktree");
        choices.setMode("library", "direct");
        choices.setMode("manual", "off");

        expect(choices.body.value).toEqual({
            projects: [{ projectId: "library", mode: "direct" }],
            mainProjectId: "library",
        });

        choices.setMode("library", "off");
        expect(choices.body.value).toEqual({ projects: [], mainProjectId: null });
    });
});
