import type { ToolAnswerData, ToolChoiceData, ToolExampleData, ToolFieldData } from "@/generated/types/core";

/** What a piece of the example call is, which gives it its colour. */
export type CallTone = "punctuation" | "key" | "value" | "literal" | "words";

/** A line of the example call: how deep it stands, and its pieces. */
export type CallLine = { depth: number; pieces: { text: string; tone: CallTone }[] };

/** What the call holds: all fields or only those a call needs, in the shapes the reader chose. */
type CallScope = { isWhole: boolean; shapes: Record<string, string> };

type CallNode =
    | { type: "object"; entries: { key: string; node: CallNode }[] }
    | { type: "list"; items: CallNode[] }
    | { type: "example"; example: ToolExampleData };

const INDENT = "  ";

/** What the addresses of the fields a tool gives back begin with, apart from those it takes. */
export const ANSWER_PATH = "answer";

/** The address of a field among all fields of a tool, such as trigger.repeat. */
export function pathOfField(parent: string, name: string): string {
    return parent === "" ? name : `${parent}.${name}`;
}

/** The shape of the field the reader chose, or its first; none for a field without shapes. */
export function chosenShape(
    field: ToolFieldData,
    path: string,
    shapes: Record<string, string>,
): ToolChoiceData | undefined {
    return field.choices.find(({ label }) => label === shapes[path]) ?? field.choices[0];
}

/** The lines of a call of the tool with these fields. */
export function callLines(fields: ToolFieldData[], scope: CallScope): CallLine[] {
    return linesOf(objectOf(fields, "", scope), 0);
}

/** The lines of an answer, with the fields every answer has. */
export function answerLines(answer: ToolAnswerData, shapes: Record<string, string>): CallLine[] {
    const held: CallNode =
        answer.example === null
            ? objectOf(answer.fields, ANSWER_PATH, { isWhole: false, shapes })
            : { type: "example", example: answer.example };

    return linesOf(answer.isList ? { type: "list", items: [held] } : held, 0);
}

/** The lines as the text of the call. */
export function callText(lines: CallLine[]): string {
    return lines.map(({ depth, pieces }) => INDENT.repeat(depth) + pieces.map(({ text }) => text).join("")).join("\n");
}

function objectOf(fields: ToolFieldData[], parent: string, scope: CallScope): CallNode {
    const shown = fields.filter((field) => scope.isWhole || field.isRequired || namesItsShape(field));

    return {
        type: "object",
        entries: shown.map((field) => ({
            key: field.name,
            node: nodeOf(field, pathOfField(parent, field.name), scope),
        })),
    };
}

/** Whether the field takes one value alone: it then says which shape its object has, so a call always gives it. */
function namesItsShape({ values }: ToolFieldData): boolean {
    return values.length === 1;
}

function nodeOf(field: ToolFieldData, path: string, scope: CallScope): CallNode {
    const held = heldBy(field, path, scope);

    return field.isList ? { type: "list", items: [held] } : held;
}

function heldBy(field: ToolFieldData, path: string, scope: CallScope): CallNode {
    if (field.example !== null) return { type: "example", example: field.example };

    return objectOf(chosenShape(field, path, scope.shapes)?.fields ?? field.fields, path, scope);
}

function linesOf(node: CallNode, depth: number): CallLine[] {
    if (node.type === "example") return [{ depth, pieces: [pieceOf(node.example)] }];
    if (node.type === "list")
        return framed(
            "[",
            node.items.map((item) => linesOf(item, depth + 1)),
            "]",
            depth,
        );

    const entries = node.entries.map(({ key, node: value }) => withKey(key, linesOf(value, depth + 1)));

    return framed("{", entries, "}", depth);
}

function framed(start: string, blocks: CallLine[][], end: string, depth: number): CallLine[] {
    if (blocks.length === 0) return [{ depth, pieces: [punctuation(start + end)] }];

    const inner = blocks.flatMap((lines, at) => (at < blocks.length - 1 ? withComma(lines) : lines));

    return [{ depth, pieces: [punctuation(start)] }, ...inner, { depth, pieces: [punctuation(end)] }];
}

function withKey(key: string, [first, ...others]: CallLine[]): CallLine[] {
    return [{ depth: first.depth, pieces: [{ text: `"${key}": `, tone: "key" }, ...first.pieces] }, ...others];
}

function withComma(lines: CallLine[]): CallLine[] {
    return lines.map((line, at) =>
        at === lines.length - 1 ? { ...line, pieces: [...line.pieces, punctuation(",")] } : line,
    );
}

function pieceOf({ text, type }: ToolExampleData): CallLine["pieces"][number] {
    return { text: type === "literal" ? text : JSON.stringify(text), tone: type };
}

function punctuation(text: string): CallLine["pieces"][number] {
    return { text, tone: "punctuation" };
}
