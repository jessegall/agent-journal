// @vitest-environment happy-dom
import { openSearchPanel } from "@codemirror/search";
import { EditorView } from "@codemirror/view";
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { translate } from "@shared/translate";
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

describe("the find bar of a whole file", () => {
    const words = "const Total = 1;\ntotal += totals;\nconst other = total;";

    async function finding(code = words) {
        const { view, editor } = await opened({ code });

        openSearchPanel(editor);
        await vi.waitFor(() => expect(view.find("[data-find-bar]").exists()).toBe(true));

        const field = view.get<HTMLInputElement>("[data-find-bar] input");
        const count = () => view.get("[data-find-count]").text();
        const chosen = () => editor.state.doc.lineAt(editor.state.selection.main.from).number;
        const button = (name: "match_case" | "whole_word" | "regex" | "next" | "previous" | "close") =>
            view.get(`[data-find-bar] button[aria-label="${translate(`core.frontend.code.find.${name}`)}"]`);
        const counted = (current: number, total: number) =>
            translate("core.frontend.code.find.count", { current, total });

        return { view, editor, field, count, chosen, button, counted };
    }

    it("says which match of how many is chosen, and walks them with Enter and the buttons", async () => {
        const { view, field, count, chosen, button, counted } = await finding();

        await field.setValue("total");

        expect(count()).toBe(counted(1, 4));

        await field.trigger("keydown", { key: "Enter" });
        expect(count()).toBe(counted(2, 4));
        expect(chosen()).toBe(2);

        await field.trigger("keydown", { key: "Enter", shiftKey: true });
        expect(count()).toBe(counted(1, 4));

        await button("previous").trigger("click");
        expect(count()).toBe(counted(4, 4));

        await button("next").trigger("click");
        expect(count()).toBe(counted(1, 4));
        view.unmount();
    });

    it("narrows the matches by case, whole word and a regular expression", async () => {
        const { view, field, count, button, counted } = await finding();

        await field.setValue("total");
        await button("match_case").trigger("click");
        expect(count()).toBe(counted(1, 3));
        expect(button("match_case").attributes("aria-pressed")).toBe("true");

        await button("whole_word").trigger("click");
        expect(count()).toBe(counted(1, 2));

        await field.setValue("tot.l");
        expect(count()).toBe(translate("core.frontend.code.find.no_results"));

        await button("regex").trigger("click");
        expect(count()).toBe(counted(1, 2));

        await field.setValue("(");
        expect(count()).toBe(translate("core.frontend.code.find.no_results"));
        view.unmount();
    });

    it("counts anew when the file changes", async () => {
        const { view, field, count, counted } = await finding();

        await field.setValue("total");
        await view.setProps({ code: `${words}\ntotal();` });

        expect(count()).toBe(counted(1, 5));
        view.unmount();
    });

    it("closes with Escape and with its cross", async () => {
        const { view, editor, field, button } = await finding();

        await field.trigger("keydown", { key: "Escape" });
        expect(view.find("[data-find-bar]").exists()).toBe(false);

        openSearchPanel(editor);
        await vi.waitFor(() => expect(view.find("[data-find-bar]").exists()).toBe(true));
        await button("close").trigger("click");
        expect(view.find("[data-find-bar]").exists()).toBe(false);
        view.unmount();
    });
});

describe("counts at lines and taps on numbers", () => {
    const looks = new Map([[2, { count: { number: 3, label: "3 comments" } }]]);

    function onPhone(isPhone: boolean) {
        vi.stubGlobal("matchMedia", () => ({
            matches: isPhone,
            addEventListener: () => undefined,
            removeEventListener: () => undefined,
        }));
    }

    it("puts the count at the end of the line, and says which line was pressed", async () => {
        onPhone(false);

        const { view } = await opened({ looks });
        const count = view.get(".cm-line [data-line-count]");

        await count.trigger("click");

        expect(count.text()).toBe("3");
        expect(view.emitted("count")).toEqual([[2]]);
        view.unmount();
        vi.unstubAllGlobals();
    });

    it("puts the count in place of the number on a phone, and chooses lines by two taps on numbers", async () => {
        onPhone(true);

        const chosen: ChosenCode[] = [];
        const { view, editor } = await opened(
            { looks },
            { chosen: (given) => (chosen.push(given), "") },
        );

        expect(view.find(".cm-line [data-line-count]").exists()).toBe(false);
        expect(view.find(".cm-lineNumbers [data-line-count]").exists()).toBe(true);

        const numbers = view.get(".cm-lineNumbers");
        const block = vi.spyOn(editor, "lineBlockAtHeight");

        block.mockReturnValueOnce(editor.lineBlockAt(editor.state.doc.line(1).from));
        await numbers.trigger("click");
        block.mockReturnValueOnce(editor.lineBlockAt(editor.state.doc.line(3).from));
        await numbers.trigger("click");

        expect(chosen.at(-1)).toMatchObject({ firstLine: 1, lastLine: 3, text: CODE });
        view.unmount();
        vi.unstubAllGlobals();
    });
});

