import { expect, it } from "vitest";
import { answerLines, callLines, callText } from "@components/help/toolCall";
import type { ToolFieldData } from "@/generated/types/core";

const plain = {
    typeLabel: "text",
    isRequired: false,
    isList: false,
    mark: null,
    description: null,
    values: [],
    fields: [],
    choices: [],
    example: null,
};

const title: ToolFieldData = {
    ...plain,
    name: "title",
    isRequired: true,
    example: { text: 'What it "is"', type: "words" },
};
const priority: ToolFieldData = { ...plain, name: "priority", example: { text: "0", type: "literal" } };
const users: ToolFieldData = { ...plain, name: "users", isList: true, example: { text: "The names", type: "words" } };

const trigger: ToolFieldData = {
    ...plain,
    name: "trigger",
    isRequired: true,
    choices: [
        {
            label: "time",
            fields: [{ ...plain, name: "type", values: ["time"], example: { text: "time", type: "value" } }, priority],
        },
        {
            label: "said",
            fields: [{ ...plain, name: "type", values: ["said"], example: { text: "said", type: "value" } }],
        },
    ],
};

it("writes only what a call needs, with the value that names a shape", () => {
    const lines = callLines([title, trigger, priority, users], { isWhole: false, shapes: {} });

    expect(callText(lines)).toBe(
        ["{", '  "title": "What it \\"is\\"",', '  "trigger": {', '    "type": "time"', "  }", "}"].join("\n"),
    );
});

it("writes every field of the chosen shape, a list with one item", () => {
    const lines = callLines([trigger, priority, users], { isWhole: true, shapes: { trigger: "said" } });

    expect(JSON.parse(callText(lines))).toEqual({ trigger: { type: "said" }, priority: 0, users: ["The names"] });
});

it("writes empty braces for a tool that takes nothing", () => {
    expect(callText(callLines([], { isWhole: true, shapes: {} }))).toBe("{}");
});

it("shows the fields every answer has, each of a list once, and a plain text as it is", () => {
    const id: ToolFieldData = { ...plain, name: "id", isRequired: true, example: { text: "01J…", type: "value" } };
    const answer = { typeLabel: "list of objects", isList: true, fields: [id, priority], example: null };
    const words = { typeLabel: "text", isList: false, fields: [], example: { text: "Done.", type: "value" as const } };

    expect(callText(answerLines(answer, {}))).toBe('[\n  {\n    "id": "01J…"\n  }\n]');
    expect(callText(answerLines(words, {}))).toBe('"Done."');
});
