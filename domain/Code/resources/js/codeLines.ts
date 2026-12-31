import { translate } from "@shared/translate";

/** Whole lines of a file, as they were chosen. */
export type ChosenLines = { path: string; firstLine: number; lastLine: number; code: string };

const LANGUAGE = /^[a-z0-9+#-]+$/;

/** What a choice of text holds of a file: every line it touches, whole. */
export function linesOf(path: string, text: string, firstLine: number, lastLine: number, chosen: string): ChosenLines {
    const last = chosen.endsWith("\n") && lastLine > firstLine ? lastLine - 1 : lastLine;
    const code = text
        .split("\n")
        .slice(firstLine - 1, last)
        .join("\n");

    return { path, firstLine, lastLine: last, code };
}

/** The words about the address of an editor that say which files it shows. */
function filesOf(address: string): string {
    const { pathname, searchParams } = new URL(address, window.location.origin);
    const [, type, id] = pathname.split("/");
    const folder = searchParams.get("folder") === "project" ? " folder=project" : "";

    return `${type === "chats" ? "chat" : "project"}=${id}${folder}`;
}

/**
 * The lines as they stand in a message: a line in plain words that names them, with the lines quoted under it. What
 * opens the quote says which editor holds them, so a chat can link there.
 */
export function quotedLines(address: string, lines: ChosenLines, isComment = false): string {
    const { path, firstLine, lastLine, code } = lines;
    const isOne = firstLine === lastLine;
    const plain = isOne ? "code.frontend.lead.one" : "code.frontend.lead.range";
    const commented = isOne ? "code.frontend.lead.comment_one" : "code.frontend.lead.comment_range";
    const key = isComment ? commented : plain;
    const lead = translate(key, { path, first: firstLine, last: lastLine });
    const numbers = isOne ? `${firstLine}` : `${firstLine}-${lastLine}`;
    const extension = path.slice(path.lastIndexOf(".") + 1).toLowerCase();
    const language = path.includes(".") && LANGUAGE.test(extension) ? extension : "text";
    const runs = code.match(/`{3,}/g) ?? [];
    const fence = "`".repeat(Math.max(2, ...runs.map((run) => run.length)) + 1);
    const opening = `${fence}${language} lines=${numbers} ${filesOf(address)} file=${encodeURI(path)}`;

    return `${lead}\n\n${opening}\n${code}\n${fence}`;
}

/** The first and last line an address names behind it, such as `#L30-35`; none without them. */
export function linesInAddress(url: string): { firstLine: number; lastLine: number } | null {
    const found = /#L(\d+)(?:-(\d+))?$/.exec(url);

    if (found === null) return null;

    const firstLine = Number(found[1]);

    return { firstLine, lastLine: Number(found[2] ?? found[1]) };
}
