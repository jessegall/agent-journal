import { type Editor, Extension } from "@tiptap/core";
import { Plugin, TextSelection, type Transaction } from "@tiptap/pm/state";
import type { TextFileData } from "@generated/types/core";

declare module "@tiptap/core" {
    interface Commands<ReturnType> {
        textFiles: {
            chooseFile: () => ReturnType;
        };
    }
}

interface TextFilesOptions {
    choose: () => void;
    add: (files: File[]) => void;
}

/**
 * Lets pictures and files into a text: chosen from a menu, pasted, or dropped on the place where they belong.
 */
export const TextFiles = Extension.create<TextFilesOptions>({
    name: "textFiles",

    addOptions: () => ({ choose: () => {}, add: () => {} }),

    addCommands() {
        return {
            chooseFile: () => () => {
                this.options.choose();

                return true;
            },
        };
    },

    addProseMirrorPlugins() {
        const { add } = this.options;
        const { editor } = this;

        return [
            new Plugin({
                props: {
                    handlePaste: (_view, event) => taken(event.clipboardData, add),
                    handleDrop: (view, event, _slice, isMoved) => {
                        if (isMoved || !event.dataTransfer?.files.length) return false;

                        const position = view.posAtCoords({ left: event.clientX, top: event.clientY });

                        if (position) editor.commands.setTextSelection(position.pos);

                        return taken(event.dataTransfer, add);
                    },
                },
            }),
        ];
    },
});

/** Whether what was pasted or dropped were files, which are then added. Copied words stay words. */
function taken(transfer: DataTransfer | null, add: (files: File[]) => void): boolean {
    const files = [...(transfer?.files ?? [])];

    if (files.length === 0 || transfer?.getData("text/plain")) return false;

    add(files);

    return true;
}

/** Remembers the place of the cursor while the words around it go on changing. */
export function rememberPosition(editor: Editor): { take: () => number } {
    let position = editor.state.selection.to;
    const follow = ({ transaction }: { transaction: { mapping: { map: (position: number) => number } } }): void => {
        position = transaction.mapping.map(position);
    };

    editor.on("transaction", follow);

    return {
        take: () => {
            editor.off("transaction", follow);

            return position;
        },
    };
}

/** Puts the file in the text: a picture as itself, anything else as a link with its name. The cursor goes on behind it. */
export function insertFile(editor: Editor, file: TextFileData, position: number): void {
    const marks = [{ type: "link", attrs: { href: file.href } }];
    const content = file.isImage
        ? { type: "image", attrs: { src: file.href, alt: file.name } }
        : [
              { type: "text", text: file.name, marks },
              { type: "text", text: " " },
          ];

    editor
        .chain()
        .focus()
        .insertContentAt(position, content)
        .command(({ tr, state }) => {
            const end = endOfChange(tr);

            if (!tr.doc.resolve(end).nodeAfter && file.isImage) tr.insert(end, state.schema.nodes.paragraph.create());

            tr.setSelection(TextSelection.near(tr.doc.resolve(end), 1));

            return true;
        })
        .run();
}

/** Where the last image or file that was put in ends. */
function endOfChange(transaction: Transaction): number {
    let end = transaction.selection.to;

    transaction.mapping.maps.at(-1)?.forEach((_oldStart, _oldEnd, _newStart, newEnd) => (end = newEnd));

    return end;
}
