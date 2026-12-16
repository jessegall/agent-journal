import { CompletionContext } from "@codemirror/autocomplete";
import { EditorState } from "@codemirror/state";
import { describe, expect, it } from "vitest";
import { scriptCompletion, type ScriptVocabulary } from "./scriptLanguage";

const vocabulary: ScriptVocabulary = {
    keywords: [
        { words: "SEND", help: "Sends a text." },
        { words: "STARTS WITHOUT", help: "A word of a test domain." },
    ],
    comparisons: [
        { words: "IS", help: "Is the same." },
        { words: "IS NOT", help: "Is not the same." },
        { words: "IS EMPTY", help: "Holds nothing." },
        { words: "IS ONE OF", help: "Is one of the list." },
        { words: "STARTS WITH", help: "Begins with the text." },
    ],
    triggers: [
        {
            name: "Journal.Tasks.Events.TaskCreated",
            key: "TaskCreated",
            valuesName: "event",
            values: [{ name: "title", type: "text", help: "The title of the task." }],
        },
    ],
    commands: [
        {
            name: "Journal.Inboxes.Commands.CreateMessage",
            key: "CreateMessage",
            valuesName: "",
            values: [{ name: "body", type: "text", help: "The text of the message." }],
        },
    ],
    scopes: ["Journal.Actors.Scope.Agent"],
    pages: ["Journal.Chat.Pages.Chat"],
    enums: [],
};

function offersAt(text: string): string[] {
    const state = EditorState.create({ doc: text });
    const result = scriptCompletion(vocabulary)(new CompletionContext(state, text.length, true));

    return result?.options.map((option) => option.label) ?? [];
}

describe("scriptCompletion", () => {
    it("offers the triggers after ON", () => {
        expect(offersAt("ON ")).toContain("TaskCreated");
    });

    it("offers the next words of a comparison after IS", () => {
        expect(offersAt("ON TaskCreated AS event\n  IF event.title IS ")).toEqual(["NOT", "EMPTY", "ONE"]);
    });

    it("offers the values of the block's trigger with their type and help", () => {
        expect(offersAt("ON TaskCreated AS event\n  SEND event.")).toEqual(["title"]);
    });

    it("offers the pages after REDIRECT and the values of a command in its parentheses", () => {
        expect(offersAt("ON TaskCreated AS event\n  REDIRECT ")).toEqual(["Journal.Chat.Pages.Chat"]);
        expect(offersAt("ON TaskCreated AS event\n  DISPATCH CreateMessage(")).toEqual(["body"]);
    });

    it("offers a word of a test domain among the words", () => {
        expect(offersAt("ON TaskCreated AS event\n  S")).toContain("STARTS WITHOUT");
    });
});
