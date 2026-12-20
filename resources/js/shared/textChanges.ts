import { ChangeSet, simplifyChanges } from "@tiptap/pm/changeset";
import { DOMSerializer, type Node } from "@tiptap/pm/model";
import { Transform } from "@tiptap/pm/transform";
import { Decoration, DecorationSet } from "@tiptap/pm/view";

/** The words that were added to a text, marked, and those that went, struck through where they stood. */
export function changesBetween(before: Node, after: Node): DecorationSet {
    const replaced = new Transform(before).replaceWith(0, before.content.size, after.content);
    const found = ChangeSet.create(before).addSteps(after, replaced.mapping.maps, null).changes;
    const serializer = DOMSerializer.fromSchema(after.type.schema);

    const decorations = simplifyChanges(found, after).flatMap((change) => {
        const added = change.toB > change.fromB;
        const words = before.textBetween(change.fromA, change.toA, "\n").trim();
        const marks: Decoration[] = [];

        if (added) marks.push(Decoration.inline(change.fromB, change.toB, { class: "added-words" }));

        if (words !== "") {
            marks.push(
                Decoration.widget(change.fromB, () => removedWords(before, change.fromA, change.toA, serializer), {
                    side: -1,
                }),
            );
        }

        return marks;
    });

    return DecorationSet.create(after, decorations);
}

function removedWords(before: Node, from: number, to: number, serializer: DOMSerializer): HTMLElement {
    const element = document.createElement("del");
    const slice = before.slice(from, to);
    const isInline = slice.content.firstChild?.isInline ?? true;

    element.className = "removed-words";

    if (isInline) {
        element.append(serializer.serializeFragment(slice.content));
    } else {
        element.textContent = before.textBetween(from, to, "\n");
    }

    return element;
}
