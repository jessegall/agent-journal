import type { WrittenArrow, WrittenFlow } from "@components/reading/flowDiagram";

/**
 * Reads the simplest kind of Mermaid: a flowchart of steps with arrows between them. Groups, links to press and the other
 * kinds of Mermaid are not read.
 */

const HEADER = /^(?:flowchart|graph)(?:\s+(TB|TD|BT|LR|RL))?\s*(?:;|$)/i;
const LOOKS = /^(?:%%|(?:classDef|class|style|linkStyle)\s+\S+\s)/;
const KEY = /^\s*([\p{L}\p{N}_]+(?:-[\p{L}\p{N}_]+)*)/u;
const LOOK_NAME = /^:::[\w-]+/;
const PLAIN_LINK = /^\s*(-{2,}>|-{3,}|-\.+->|-\.+-|={2,}>|={3,})(?:\s*\|([^|]*)\|)?/;
const NAMED_LINK =
    /^\s*(?:--(?![xo]\s)([^-|>]+(?:-[^-|>]+)*)(-{2,}>|-{3,})|-\.([^.|>]+)(\.+->|\.+-)|==([^=|>]+)(={2,}>|={3,}))/;

/** How the frame of a step is written around its words, the longest first. Braces are a question. */
const FRAMES = [
    ["(((", ")))"],
    ["([", "])"],
    ["((", "))"],
    ["[[", "]]"],
    ["[(", ")]"],
    ["[/", "/]"],
    ["{{", "}}"],
    ["[", "]"],
    ["(", ")"],
    ["{", "}"],
    [">", "]"],
] as const;

/** Whether the text opens as a flowchart of Mermaid, below its remarks. */
export function isMermaidFlow(text: string): boolean {
    const first = text.split("\n").find((line) => line.trim() !== "" && !line.trim().startsWith("%%"));

    return first !== undefined && HEADER.test(first.trim());
}

/** What the lines of a flowchart say. One that goes up is drawn down, and one that goes left is drawn to the right. */
export function mermaidFlowOf(lines: string[]): WrittenFlow {
    const names: WrittenFlow["names"] = new Map();
    const arrows: WrittenArrow[] = [];
    const statements = lines.filter((line) => line !== "" && !LOOKS.test(line));
    const [header, direction = "TB"] = HEADER.exec(statements[0]) ?? [""];
    const isWhole = [statements[0].slice(header.length), ...statements.slice(1)]
        .map((statement) => readStatement(statement))
        .every((isRead) => isRead);

    return { names, arrows, goesDown: !["LR", "RL"].includes(direction.toUpperCase()), isWhole };

    /** Notes the steps and arrows of a line; false for one that is not understood. */
    function readStatement(statement: string): boolean {
        let rest = statement.trim();

        while (rest !== "") {
            const start = stepsFrom(rest);

            if (start === null) return false;

            let from = start.keys;

            rest = start.rest;

            let link = linkFrom(rest);

            while (link !== null) {
                const end = stepsFrom(link.rest);

                if (end === null) return false;

                const { label, hasHead } = link;

                arrows.push(...from.flatMap((one) => end.keys.map((to) => ({ from: one, to, label, hasHead }))));
                from = end.keys;
                rest = end.rest;
                link = linkFrom(rest);
            }

            rest = rest.trim();

            if (rest !== "" && !rest.startsWith(";")) return false;

            rest = rest.replace(/^;+\s*/, "");
        }

        return true;
    }

    /** The steps a text opens with, one or more with `&` between them. */
    function stepsFrom(text: string): { keys: string[]; rest: string } | null {
        const keys: string[] = [];
        let rest = text;

        do {
            const step = stepFrom(rest.replace(/^\s*&/, ""));

            if (step === null) return null;

            keys.push(step.key);
            rest = step.rest;
        } while (/^\s*&/.test(rest));

        return { keys, rest };
    }

    function stepFrom(text: string): { key: string; rest: string } | null {
        const [start, key] = KEY.exec(text) ?? [];

        if (start === undefined || key === undefined || key === "subgraph" || key === "click") return null;

        const after = text.slice(start.length);
        const frame = FRAMES.find(([open]) => after.startsWith(open));

        if (frame === undefined) {
            if (!names.has(key)) names.set(key, { name: key, isQuestion: false });

            return { key, rest: after.replace(LOOK_NAME, "") };
        }

        const words = wordsIn(after, frame);

        if (words === null) return null;

        names.set(key, { name: words.name, isQuestion: frame[0] === "{" || words.name.endsWith("?") });

        return { key, rest: words.rest.replace(LOOK_NAME, "") };
    }
}

/** The words within the frame of a step, which stand in quotes when they hold a sign of a frame themselves. */
function wordsIn(text: string, [open, close]: readonly [string, string]): { name: string; rest: string } | null {
    const inside = text.slice(open.length);
    const [quoted] = /^\s*"[^"]*"\s*/.exec(inside) ?? [""];
    const end = inside.indexOf(close, quoted.length);

    if (end === -1 || (quoted !== "" && end !== quoted.length)) return null;

    const name = plainWords(inside.slice(0, end));

    return name === "" ? null : { name, rest: inside.slice(end + close.length) };
}

function linkFrom(text: string): { label: string; hasHead: boolean; rest: string } | null {
    const [plain, sign, bar = ""] = PLAIN_LINK.exec(text) ?? [];

    if (plain !== undefined && sign !== undefined) {
        return { label: plainWords(bar), hasHead: sign.endsWith(">"), rest: text.slice(plain.length) };
    }

    const [named, ...parts] = NAMED_LINK.exec(text) ?? [];
    const [label, end] = parts.filter((part) => part !== undefined);

    return named === undefined
        ? null
        : { label: plainWords(label), hasHead: end.endsWith(">"), rest: text.slice(named.length) };
}

/** The words without the quotes around them, with a line break in them as a space. */
function plainWords(text: string): string {
    return text
        .trim()
        .replace(/^"(.*)"$/s, "$1")
        .replace(/<br\s*\/?>/gi, " ")
        .replace(/\s+/g, " ")
        .trim();
}
