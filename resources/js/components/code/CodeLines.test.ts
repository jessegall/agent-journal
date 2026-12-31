// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import CodeLines from "./CodeLines.vue";

const CODE = "<?php\n\n$a = 1;\n";

describe("CodeLines", () => {
    it("keeps its text the code itself, with numbers and signs beside it", () => {
        const view = mount(CodeLines, {
            props: {
                code: CODE,
                firstLine: 7,
                looks: new Map([[9, { tone: "added", sign: "+", dot: "ring" } as const]]),
            },
        });

        const lines = view.findAll("[data-code-line]");

        expect(view.get("code").element.textContent).toBe(CODE);
        expect(lines.map((line) => line.attributes("data-number"))).toEqual(["7", "8", "9", "10"]);
        expect(lines[2].attributes("data-tone")).toBe("added");
        expect(lines[2].attributes("data-sign")).toBe("+");
        expect(lines[2].get("[data-dot]").attributes("data-dot")).toBe("ring");
    });

    it("colours code by the ending of its file and stays plain without a grammar", async () => {
        const view = mount(CodeLines, { props: { code: "SELECT 1", fileName: "queries/first.sql" } });

        await vi.waitFor(() => expect(view.find(".tok-keyword").exists()).toBe(true));

        await view.setProps({ fileName: "notes.txt" });

        expect(view.find(".tok-keyword").exists()).toBe(false);
        expect(view.get("code").element.textContent).toBe("SELECT 1");
    });

    it("shows a mark where a sign turns the direction of the code", () => {
        const view = mount(CodeLines, { props: { code: "a\u202eb" } });

        expect(view.text()).toBe("a\u2022b");
    });

    it("brings the line to focus on into the middle of its box", async () => {
        const view = mount(CodeLines, { attachTo: document.body, props: { code: "a\nb\nc", firstLine: 1 } });
        const box = view.element as HTMLElement;
        const line = view.findAll("[data-code-line]")[2].element as HTMLElement;
        Object.defineProperty(line, "offsetTop", { value: 200 });
        Object.defineProperty(box, "clientHeight", { value: 100 });

        await view.setProps({ focusLine: 3 });
        await vi.waitFor(() => expect(box.scrollTop).toBe(150));
        view.unmount();
    });
});
