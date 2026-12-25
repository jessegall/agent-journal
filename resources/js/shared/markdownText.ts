import type { Editor, JSONContent } from "@tiptap/core";

type BlockNode = Editor["state"]["doc"];

interface StoredBlock {
    nodes: BlockNode[];
    source: string;
    gap: string;
}

interface ReadBlock {
    content: JSONContent[];
    source: string;
    gap: string;
}

const BLANK_LINE = "\n\n";
/** The words that make a quote a note, which only do so on a line of their own. */
const NOTE_LINE = /^> (\[!(?:NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]) /;
const LINE_END = /[ \t]*\n[ \t]*/g;
const REPLACEABLE = /\\([\\`*_[\]~])|&(lt|gt|amp|quot);|\[(https?:\/\/[^\s\]]+)\]\(([^\s)]+)\)/g;
const ENTITIES: Record<string, string> = { lt: "<", gt: ">", amp: "&", quot: '"' };

/**
 * The Markdown of the text in an editor. A block nobody changed is written back exactly as it was stored, and a changed one
 * with no more backslashes than it needs. HTML in a text stays the words it is.
 */
export class MarkdownText {
    private blocks: StoredBlock[] = [];

    private ending = "";

    constructor(private readonly editor: Editor) {
        this.manager.instance.use({ tokenizer: { html: () => undefined, tag: () => undefined } });
    }

    open(text: string): void {
        const blocks = this.blocksOf(text);

        this.editor.commands.setContent(
            { type: "doc", content: blocks.flatMap((block) => block.content) },
            { emitUpdate: false },
        );

        this.ending = text.slice(text.trimEnd().length);
        this.blocks = this.storedAs(blocks);
    }

    write(): string {
        const nodes = this.editor.state.doc.children;
        let text = "";
        let previous: StoredBlock | undefined;

        for (let index = 0; index < nodes.length; ) {
            const stored = this.blocks.find((block) => startsWith(nodes.slice(index), block.nodes));
            const source = stored?.source ?? this.sourceOf(nodes[index]);

            index += stored?.nodes.length ?? 1;

            if (source === "") continue;

            text += text === "" ? source : this.gapBetween(previous, stored) + source;
            previous = stored;
        }

        return text === "" ? "" : text + this.ending;
    }

    private get manager() {
        return this.editor.storage.markdown.manager;
    }

    private blocksOf(text: string): ReadBlock[] {
        const blocks: ReadBlock[] = [];

        for (const token of this.manager.instance.lexer(text)) {
            const source = token.raw.trimEnd();
            const gap = token.raw.slice(source.length);

            if (source === "") {
                const last = blocks.at(-1);

                if (last) last.gap += gap;
                continue;
            }

            blocks.push({ content: this.contentOf(source), source, gap });
        }

        return blocks;
    }

    private contentOf(source: string): JSONContent[] {
        const content = (this.manager.parse(source).content ?? []).map(withJoinedLines);

        return content.length > 0 ? content : [{ type: "paragraph", content: [{ type: "text", text: source }] }];
    }

    private storedAs(blocks: ReadBlock[]): StoredBlock[] {
        const nodes = this.editor.state.doc.children;
        let start = 0;

        return blocks.map(({ content, source, gap }) => {
            const blockNodes = nodes.slice(start, start + content.length);

            start += content.length;

            return { nodes: blockNodes, source, gap };
        });
    }

    private gapBetween(previous: StoredBlock | undefined, next: StoredBlock | undefined): string {
        if (!previous || !next) return BLANK_LINE;

        return this.blocks.indexOf(next) === this.blocks.indexOf(previous) + 1 ? previous.gap : BLANK_LINE;
    }

    private sourceOf(node: BlockNode): string {
        if (node.isTextblock && node.childCount === 0 && node.type.name === "paragraph") return "";

        const content = node.toJSON() as JSONContent;
        const written = this.manager.serialize({ type: "doc", content: [content] }).trim();

        return this.simplestOf(written).replace(NOTE_LINE, "> $1\n> ");
    }

    private simplestOf(written: string): string {
        const meaning = this.meaningOf(written);
        const simplest = written.replace(REPLACEABLE, plainOf);

        if (this.meaningOf(simplest) === meaning) return simplest;

        let text = written;

        for (const match of [...written.matchAll(REPLACEABLE)].reverse()) {
            const plain = match[0].replace(REPLACEABLE, plainOf);
            const shorter = text.slice(0, match.index) + plain + text.slice(match.index + match[0].length);

            if (this.meaningOf(shorter) === meaning) text = shorter;
        }

        return text;
    }

    private meaningOf(text: string): string {
        return JSON.stringify(this.manager.parse(text));
    }
}

/** The block with each line end inside a paragraph as the space Markdown takes it for; code keeps its lines. */
function withJoinedLines(node: JSONContent): JSONContent {
    if (node.type === "codeBlock") return node;
    if (node.text !== undefined) return { ...node, text: node.text.replace(LINE_END, " ") };

    return node.content === undefined ? node : { ...node, content: node.content.map(withJoinedLines) };
}

function startsWith(nodes: readonly BlockNode[], start: readonly BlockNode[]): boolean {
    return start.length > 0 && start.every((node, offset) => nodes[offset] === node);
}

function plainOf(written: string, escaped?: string, entity?: string, label?: string, address?: string): string {
    if (escaped) return escaped;
    if (entity) return ENTITIES[entity];

    return label?.replace(/\\(.)/g, "$1") === address ? (address ?? written) : written;
}
