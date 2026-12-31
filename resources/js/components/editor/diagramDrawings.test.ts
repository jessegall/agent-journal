// @vitest-environment happy-dom
import { Editor } from "@tiptap/core";
import { expect, it, vi } from "vitest";
import { TEXT_EXTENSIONS } from "@shared/textExtensions";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { DiagramDrawings } = await import("./diagramDrawings");

function editorWith(language: string, text: string): Editor {
    const code = { type: "codeBlock", attrs: { language }, content: [{ type: "text", text }] };
    const content = { type: "doc", content: [{ type: "paragraph" }, code] };

    return new Editor({ extensions: [...TEXT_EXTENSIONS, DiagramDrawings], content });
}

it("draws a diagram in place of its lines, and shows the lines once the cursor stands in them", () => {
    const editor = editorWith("diagram", "Call -> Book");

    expect(editor.view.dom.querySelectorAll("[data-diagram-step]")).toHaveLength(2);
    expect(editor.view.dom.querySelector("pre")?.classList.contains("hidden")).toBe(true);

    editor.commands.setTextSelection(4);

    expect(editor.view.dom.querySelector("pre")?.classList.contains("hidden")).toBe(false);
    expect(editor.getText()).toContain("Call -> Book");
    editor.destroy();
});

it("leaves other code, and a diagram without any arrow, as they are written", () => {
    for (const editor of [
        editorWith("js", "a -> b"),
        editorWith("diagram", "Nothing yet"),
        editorWith("diagram", "a -> b\nb ->"),
    ]) {
        expect(editor.view.dom.querySelector("[data-flow-diagram]")).toBeNull();
        expect(editor.view.dom.querySelector("pre")?.classList.contains("hidden")).toBe(false);
        editor.destroy();
    }
});

it("keeps drawing the lines that are understood while the next one is written", () => {
    const editor = editorWith("diagram", "Call -> Book\nBook ->");

    editor.commands.setTextSelection(4);

    expect(editor.view.dom.querySelectorAll("[data-diagram-step]")).toHaveLength(2);
    editor.destroy();
});

it("leaves the keys on the button of a diagram to that button", () => {
    const editor = editorWith("diagram", "Call -> Book");
    const enter = new KeyboardEvent("keydown", { key: "Enter", bubbles: true, cancelable: true });

    editor.view.dom.querySelector("[data-diagram-large] button")?.dispatchEvent(enter);

    expect(enter.defaultPrevented).toBe(false);
    expect(editor.getText()).toContain("Call -> Book");
    editor.destroy();
});

it("draws a chart in place of its lines", () => {
    const editor = editorWith("chart", "lines: T\nA | B\n1 | 2\n2 | 3");

    expect(editor.view.dom.querySelectorAll("[data-chart]")).toHaveLength(1);
    editor.destroy();
});
