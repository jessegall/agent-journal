import { expect, it } from "vitest";
import type { TriggerFormData, TriggerInputData } from "@generated/types/core";
import { draftOf, exampleOf, rowOfDraft, writtenAs } from "./triggerDraft";

function input(name: string, type: TriggerInputData["type"], more: Partial<TriggerInputData> = {}): TriggerInputData {
    return {
        name,
        type,
        label: name,
        isList: type === "words" || type === "tokens",
        isRequired: false,
        isCode: false,
        isDotted: false,
        hasPlurals: false,
        isExample: true,
        choices: [],
        dependsOn: null,
        about: name,
        ...more,
    };
}

const command: TriggerFormData = {
    key: "command.before",
    label: "Before a command",
    group: "Before work",
    icon: "term",
    inputs: [input("program", "text"), input("arguments", "tokens"), input("option", "text")],
};

it("turns a saved row into fields and back, leaving empty fields out", () => {
    const row = { key: "command.before", program: "git", arguments: ["push", "origin"] };
    const draft = draftOf(command, row);

    expect(draft).toEqual({ program: "git", arguments: "push origin", option: "" });
    expect(rowOfDraft(command, draft)).toEqual(row);
    expect(exampleOf(command, draft)).toBe("git push origin");
});

it("keeps whom a row holds for", () => {
    const draft = draftOf(command, { program: "ffmpeg" });

    expect(rowOfDraft(command, draft, "agent-1")).toEqual({
        key: "command.before",
        program: "ffmpeg",
        onlyFor: "agent-1",
    });
});

it("gives an ending its dot", () => {
    const endings = input("endings", "words", { isDotted: true });

    expect(writtenAs(endings, "vue")).toBe(".vue");
    expect(writtenAs(endings, ".srt")).toBe(".srt");
});
