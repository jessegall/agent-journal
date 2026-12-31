/** The language a code block names to be drawn as a chart. */
export const CHART = "chart";

const MOST_NAMES = 12;
const MOST_NUMBERS = 500;
const LONGEST_TEXT = 50_000;
const LONGEST_NUMBER = 40;
const LARGEST_NUMBER = 1e15;
const LONGEST_QUOTE = 40;

export type ChartType = "lines" | "columns" | "bars" | "share";

/** What stands above the numbers: the kind of chart, whether each column has a plot of its own, and the title. */
export type ChartHead = { type: ChartType; isApart: boolean; title: string | null };

/** A number as it is written, with its value; a missing one has no value. */
export type ChartCell = { written: string; value: number | null; unit: string };

export type ChartPlace = { name: string; cells: ChartCell[] };

/** The table of a chart: what the places are called, the name of each column and a row for each place. */
export type ChartNumbers = { placesName: string; names: string[]; places: ChartPlace[] };

export type Chart = ChartHead & ChartNumbers;

/** Why no chart can be drawn, with what was written where that says it. */
export type ChartProblem =
    | { reason: "type" | "number" | "large" | "negative"; written: string }
    | { reason: "units"; written: string; other: string }
    | { reason: "row"; written: string }
    | { reason: "empty" | "names" | "numbers" | "long" };

/** A chart that cannot be drawn keeps its title and its table as written. */
export type UndrawnChart = { chart?: never; problem: ChartProblem; title: string | null; rows: string[][] };

export type ChartReading = { chart: Chart; problem?: never; rows?: never } | UndrawnChart;

const TYPES: Record<string, ChartType> = {
    line: "lines",
    lines: "lines",
    column: "columns",
    columns: "columns",
    bar: "bars",
    bars: "bars",
    share: "share",
    shares: "share",
    pie: "share",
};

const NUMBER = /^([+\-−]?)((?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d+)?)\s?([%a-zA-Zµ°/]{0,8})$/;
const MISSING = ["", "-", "–", "—", "n/a"];
const RULE = /^:?-+:?$/;

export function isChart(language: string | null): boolean {
    return (language ?? "").toLowerCase().split(" ")[0] === CHART;
}

/** A chart whose numbers stand elsewhere: the lines above, and the line that names them, such as `metric: metric:ID`. */
export type ChartSource = { headText: string; line: string };

const SOURCE = /^([a-z][a-z-]*)\s*:\s*\1:[0-9a-z]{26}\b/i;

/** The line that names where a chart's numbers stand; none for a chart with a table of its own. */
export function chartSourceOf(text: string): ChartSource | null {
    const lines = linesOf(text.slice(0, LONGEST_TEXT));
    const { head, rest } = headOf(lines);

    if (head === null || rest.length !== 1 || !SOURCE.test(rest[0])) return null;

    return { headText: lines.slice(0, lines.length - 1).join("\n"), line: rest[0] };
}

/** The chart a text describes, or why it cannot be drawn. */
export function chartIn(text: string): ChartReading {
    const lines = linesOf(text.slice(0, LONGEST_TEXT));
    const { head, title, written, rest } = headOf(lines);
    const rows = rowsOf(rest);
    const undrawn = (problem: ChartProblem): UndrawnChart => ({ problem, title, rows });

    if (text.length > LONGEST_TEXT) return undrawn({ reason: "long" });
    if (head === null) return undrawn({ reason: "type", written: quoteOf(written) });

    const read = numbersFrom(rows);

    if (read.problem) return undrawn(read.problem);

    const chart = { ...head, ...read.numbers };
    const wrong = problemOf(chart);

    return wrong ? undrawn(wrong) : { chart };
}

/** The head of a chart, also of one whose table is still being written; none before the kind can be read. */
export function chartHeadOf(text: string): ChartHead | null {
    return headOf(linesOf(text.slice(0, LONGEST_TEXT))).head;
}

function linesOf(text: string): string[] {
    return text
        .split("\n")
        .map((line) => line.trim())
        .filter((line) => line !== "");
}

/** Reads `lines: Title`, or a `type:` and a `title:` line in either order. */
function headOf(lines: string[]) {
    const fields: { type?: string; title?: string } = {};
    let used = 0;

    for (const line of lines.slice(0, 2)) {
        const field = /^(type|title)\s*:(.*)$/i.exec(line);

        if (!field) break;

        fields[field[1].toLowerCase() as "type" | "title"] = field[2].trim();
        used++;
    }

    if (used === 0) {
        const [first = ""] = lines;
        const colon = first.indexOf(":");

        fields.type = colon < 0 ? first : first.slice(0, colon);
        fields.title = colon < 0 ? "" : first.slice(colon + 1).trim();
        used = 1;
    }

    const written = fields.type ?? "";
    const words = written
        .toLowerCase()
        .split(/\s+/)
        .filter((word) => word !== "" && word !== "chart");
    const isApart = words.length === 2 && words[1] === "apart";
    const type = words.length === 1 || isApart ? (TYPES[words[0]] ?? null) : null;
    const isKnown = type !== null && (!isApart || type === "lines");

    const title = fields.title || null;
    const head: ChartHead | null = isKnown ? { type, isApart, title } : null;

    return {
        head,
        title,
        written,
        rest: lines.slice(used),
    };
}

/** The cells of each line of the table, without the rule under a Markdown header. */
function rowsOf(lines: string[]): string[][] {
    const separator = lines.some((line) => line.includes("|")) ? "|" : ",";
    const rows = lines.map((line) => cellsOf(line, separator));

    if (rows.length > 1 && rows[1].every((cell) => RULE.test(cell))) rows.splice(1, 1);

    return rows;
}

/** The numbers under the head. */
function numbersFrom(rows: string[][]): { numbers: ChartNumbers; problem?: never } | { problem: ChartProblem } {
    const [header, ...body] = rows;

    if (!header || header.length < 2 || body.length === 0) return { problem: { reason: "empty" } };

    const [placesName, ...names] = header;

    if (body.length * names.length > MOST_NUMBERS) return { problem: { reason: "numbers" } };

    const places: ChartPlace[] = [];

    for (const [name, ...written] of body) {
        if (written.length !== names.length) return { problem: { reason: "row", written: quoteOf(name) } };

        const cells: ChartCell[] = [];

        for (const one of written) {
            const cell = cellOf(one);

            if (cell === null) return { problem: { reason: "number", written: quoteOf(one) } };

            if (Math.abs(cell.value ?? 0) > LARGEST_NUMBER) {
                return { problem: { reason: "large", written: quoteOf(one) } };
            }

            cells.push(cell);
        }

        places.push({ name, cells });
    }

    return { numbers: { placesName, names, places } };
}

function cellsOf(line: string, separator: string): string[] {
    const inner = separator === "|" ? line.replace(/^\|/, "").replace(/\|$/, "") : line;

    return inner.split(separator).map((cell) => cell.trim());
}

function cellOf(written: string): ChartCell | null {
    if (MISSING.includes(written.toLowerCase())) return { written, value: null, unit: "" };

    const found = written.length > LONGEST_NUMBER ? null : NUMBER.exec(written);

    if (!found) return null;

    const [, sign, digits, unit] = found;
    const value = Number(digits.replaceAll(",", "")) * (sign === "-" || sign === "−" ? -1 : 1);

    return { written, value, unit };
}

/** What keeps a table that is read whole from being drawn. */
function problemOf({ type, isApart, names, places }: Chart): ChartProblem | null {
    const parts = type === "share" && names.length === 1 ? places.length : names.length;

    if (parts > MOST_NAMES) return { reason: "names" };

    const cells = places.flatMap((place) => place.cells);

    if (cells.every((cell) => cell.value === null)) return { reason: "empty" };

    const below = type === "lines" ? undefined : cells.find((cell) => (cell.value ?? 0) < 0);

    if (below) return { reason: "negative", written: below.written };

    const scales = isApart ? names.map((_, column) => places.map((place) => place.cells[column])) : [cells];

    for (const scale of scales) {
        const units = [...new Set(scale.filter((cell) => cell.value).map((cell) => cell.unit))];

        if (units.length > 1) return { reason: "units", written: units[0], other: units[1] };
    }

    return null;
}

function quoteOf(written: string): string {
    return written.length > LONGEST_QUOTE ? `${written.slice(0, LONGEST_QUOTE)}…` : written;
}
