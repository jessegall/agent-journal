// @vitest-environment happy-dom
import { EditorView } from "@codemirror/view";
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
// Loaded beforehand, as CodeLines fetches it only once a whole file is shown.
import "./CodeFile.vue";
import CodeLines from "./CodeLines.vue";
import type { ChosenCode } from "./codePlace";

const CODE = "const first = 1;\nconst second = 2;\nconst third = 3;";

type Given = InstanceType<typeof CodeLines>["$props"];

async function opened(props: Partial<Given> = {}, slots: Record<string, (chosen: ChosenCode) => unknown> = {}) {
    const view = mount(CodeLines, {
        attachTo: document.body,
        props: { code: CODE, isWhole: true, ...props },
        slots,
    });

    await vi.waitFor(() => expect(view.find(".cm-editor").exists()).toBe(true));

    return { view, editor: EditorView.findFromDOM(view.get<HTMLElement>(".cm-editor").element)! };
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("a whole file in CodeLines", () => {
    it("draws only the lines in view of a long file", async () => {
        const code = Array.from({ length: 20_000 }, (_, index) => `line ${index + 1}`).join("\n");
        const { view, editor } = await opened({ code });

        expect(editor.state.doc.lines).toBe(20_000);
        expect(view.findAll(".cm-line").length).toBeLessThan(1_000);
        view.unmount();
    });

    it("has the colours of all code, by the ending of its file", async () => {
        const { view } = await opened({ fileName: "web/src/refund.ts" });

        await vi.waitFor(() => expect(view.find(".tok-keyword").exists()).toBe(true));
        view.unmount();
    });

    it("shows a mark for each sign that turns the direction, and keeps it in the text", async () => {
        const { view, editor } = await opened({ code: "a\u202eb\u202ac" });

        expect(view.findAll(".cm-specialChar")).toHaveLength(2);
        expect(editor.state.doc.toString()).toBe("a\u202eb\u202ac");
        view.unmount();
    });

    it("cannot be typed in, and still takes a newer text and keeps the place", async () => {
        const { view, editor } = await opened({ focusLine: 3 });

        expect(editor.state.readOnly).toBe(true);
        expect(view.get(".cm-content").attributes("contenteditable")).toBe("false");

        await view.setProps({ code: `// new\n${CODE}` });

        expect(editor.state.doc.toString()).toBe(`// new\n${CODE}`);
        expect(editor.state.doc.lineAt(editor.state.selection.main.head).number).toBe(4);
        view.unmount();
    });

    it("says what is typed and where the cursor stands when it can be typed in", async () => {
        const { view, editor } = await opened({ isEditable: true });

        editor.dispatch({ changes: { from: 0, insert: "a" }, selection: { anchor: 1 } });

        expect(view.emitted("change")).toEqual([[`a${CODE}`]]);
        expect(view.emitted("place")).toEqual([[{ line: 1, column: 2 }]]);
        view.unmount();
    });

    it("gives each line its look, also when that changes", async () => {
        const { view } = await opened({ looks: new Map([[2, { tone: "added" } as const]]) });

        expect(view.get('.cm-line[data-tone="added"]').text()).toBe("const second = 2;");

        await view.setProps({
            looks: new Map([
                [3, { tone: "removed", dot: "ring" } as const],
                [9, { tone: "added" } as const],
            ]),
        });

        expect(view.find('.cm-line[data-tone="added"]').exists()).toBe(false);
        expect(view.get('.cm-line[data-tone="removed"]').attributes("data-line-dot")).toBe("ring");
        view.unmount();
    });

    it("hands the chosen lines to what stands beside them", async () => {
        const { view, editor } = await opened(
            {},
            { chosen: ({ firstLine, lastLine, text }) => `${firstLine}-${lastLine}:${text.length}` },
        );
        const from = editor.state.doc.line(2).from;
        const [, second, third] = view.findAll(".cm-line").map((line) => line.element);

        window.getSelection()?.setBaseAndExtent(second, 0, third, third.childNodes.length);
        document.dispatchEvent(new Event("selectionchange"));

        await vi.waitFor(() => expect(view.text()).toContain(`2-3:${CODE.length - from}`));
        view.unmount();
    });
});
