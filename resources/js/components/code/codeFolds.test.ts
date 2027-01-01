// @vitest-environment happy-dom
import { foldAll, foldedRanges, unfoldAll } from "@codemirror/language";
import { EditorView } from "@codemirror/view";
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { translate } from "@shared/translate";
// Loaded beforehand, as CodeLines fetches it only once a whole file is shown.
import "./CodeFile.vue";
import CodeLines from "./CodeLines.vue";
import { forgetClosedFolds, foldsKey } from "./keptFolds";

type Given = InstanceType<typeof CodeLines>["$props"];

const PHP = `<?php

namespace App;

use App\\One;
use App\\Two;

// A comment between imports.
use App\\Three;

final class Thing
{
    public function list(): array
    {
        return [
            'one',
        ];
    }
}`;

async function opened(props: Partial<Given> & { code: string }) {
    const view = mount(CodeLines, { attachTo: document.body, props: { isWhole: true, ...props } });

    await vi.waitFor(() => expect(view.find(".cm-editor").exists()).toBe(true));

    return { view, editor: EditorView.findFromDOM(view.get<HTMLElement>(".cm-editor").element)! };
}

/** The lines of each folded block, from the line its dots stand on to its last one. */
function folded(editor: EditorView): string[] {
    const lines: string[] = [];

    foldedRanges(editor.state).between(0, editor.state.doc.length, (from, to) => {
        lines.push(`${editor.state.doc.lineAt(from).number}-${editor.state.doc.lineAt(to).number}`);
    });

    return lines;
}

afterEach(() => {
    forgetClosedFolds("editor", []);
    document.body.innerHTML = "";
});

describe("a file that opens with its imports folded", () => {
    const files: [string, string, string, string][] = [
        ["PHP", "Thing.php", PHP, "5-9"],
        [
            "TypeScript",
            "thing.ts",
            'import { one } from "./one";\nimport {\n    two,\n    three,\n} from "./two";\n\nexport const four = 4;',
            "1-5",
        ],
        [
            "Vue",
            "Thing.vue",
            '<script setup lang="ts">\nimport { ref } from "vue";\nimport Two from "./Two.vue";\n\nconst one = ref(1);\n</script>\n\n<template>\n    <Two />\n</template>',
            "2-3",
        ],
        ["Python", "thing.py", '"""Words."""\nimport os\nfrom a import (\n    b,\n)\n\nimport sys\n\nx = 1', "2-7"],
        [
            "Go",
            "thing.go",
            'package main\n\nimport (\n\t"fmt"\n\t"os"\n)\n\nfunc main() {\n\tfmt.Println(os.Args)\n}',
            "3-6",
        ],
        ["Go, one line each", "one.go", 'package main\n\nimport "fmt"\nimport "os"\n\nvar x = 1', "3-4"],
        ["Rust", "thing.rs", "use std::fs;\npub use a::{\n    b,\n};\n\nfn main() {}", "1-4"],
        ["Java", "Thing.java", "package a;\n\nimport a.B;\nimport a.C;\n\nclass Thing {}", "3-4"],
        ["Kotlin", "Thing.kt", "import a.B\nimport a.C\n\nclass Thing", "1-2"],
        ["C#", "Thing.cs", "using System;\nusing System.Linq;\n\nclass Thing {}", "1-2"],
        ["C", "thing.c", "#include <stdio.h>\n#include <stdlib.h>\n\nint main() {}", "1-2"],
    ];

    it.each(files)("folds the imports of a %s file, and nothing else", async (_language, fileName, code, block) => {
        const { view, editor } = await opened({ code, fileName, foldsKey: foldsKey("editor", fileName) });

        await vi.waitFor(() => expect(folded(editor)).toEqual([block]));
        expect(editor.state.doc.toString()).toBe(code);
        view.unmount();
    });

    it("leaves a single import open, and every file without a name for its folds", async () => {
        const one = await opened({ code: "import os\n\nx = 1", fileName: "a.py", foldsKey: foldsKey("editor", "a") });
        const unnamed = await opened({ code: "import os\nimport sys", fileName: "b.py" });

        await vi.waitFor(() => expect(one.view.find(".tok-keyword").exists()).toBe(true));
        await vi.waitFor(() => expect(unnamed.view.find(".tok-keyword").exists()).toBe(true));
        expect(folded(one.editor)).toEqual([]);
        expect(folded(unnamed.editor)).toEqual([]);
        one.view.unmount();
        unnamed.view.unmount();
    });

    it("folds the imports at the top of a long file", async () => {
        const code = `<?php\n\nuse A;\nuse B;\n\n${"$value = 1;\n".repeat(50_000)}`;
        const { view, editor } = await opened({ code, fileName: "long.php", foldsKey: foldsKey("editor", "long") });

        await vi.waitFor(() => expect(folded(editor)).toEqual(["3-4"]));
        view.unmount();
    });

    it("opens the block around the line a link goes to", async () => {
        const { view, editor } = await opened({
            code: PHP,
            fileName: "Thing.php",
            focusLine: 6,
            foldsKey: foldsKey("editor", "linked"),
        });

        await vi.waitFor(() => expect(view.find(".tok-keyword").exists()).toBe(true));
        expect(folded(editor)).toEqual([]);

        await view.setProps({ focusLine: null });
        foldAll(editor);
        await view.setProps({ focusLine: 5 });
        expect(folded(editor)).not.toContain("5-9");
        view.unmount();
    });
});

describe("the arrows and dots of a whole file", () => {
    it("folds functions, classes and arrays by the keys, and unfolds them all", async () => {
        const { view, editor } = await opened({ code: PHP, fileName: "Thing.php" });

        await vi.waitFor(() => expect(view.find(".tok-keyword").exists()).toBe(true));
        expect(view.findAll(".cm-foldGutter")).toHaveLength(1);

        const arrows = view.findAll('.code-fold-arrow[data-fold="open"]');

        // The imports, the class, its method and the array.
        expect(arrows.length).toBeGreaterThanOrEqual(4);

        foldAll(editor);
        expect(folded(editor)).not.toEqual([]);
        unfoldAll(editor);
        expect(folded(editor)).toEqual([]);
        view.unmount();
    });

    it("folds indented blocks in a language without a syntax tree", async () => {
        const code = "func main() {\n\tif true {\n\t\tone()\n\t}\n}";
        const { view, editor } = await opened({ code, fileName: "a.go" });

        await vi.waitFor(() => expect(view.findAll('.code-fold-arrow[data-fold="open"]')).toHaveLength(2));
        foldAll(editor);
        expect(folded(editor)).toEqual(["1-5"]);
        view.unmount();
    });

    it("opens a folded block by its dots, which are a named button", async () => {
        const { view, editor } = await opened({
            code: PHP,
            fileName: "Thing.php",
            foldsKey: foldsKey("editor", "dots"),
        });

        await vi.waitFor(() => expect(view.find("button.cm-foldPlaceholder").exists()).toBe(true));

        const dots = view.get("button.cm-foldPlaceholder");

        expect(dots.attributes("aria-label")).toBe(translate("core.frontend.code.fold.unfold"));
        await dots.trigger("click");
        expect(folded(editor)).toEqual([]);
        view.unmount();
    });

    it("shows the comments of folded lines on the line of the block", async () => {
        const looks = new Map([
            [6, { dot: "ring" as const, count: { number: 2, label: "two" } }],
            [9, { count: { number: 1, label: "one" } }],
        ]);
        const { view } = await opened({ code: PHP, fileName: "Thing.php", looks, foldsKey: foldsKey("editor", "c") });

        await vi.waitFor(() => expect(view.find("button.cm-foldPlaceholder").exists()).toBe(true));

        const line = view.get(".cm-line:has(.cm-foldPlaceholder)");

        expect(line.attributes("data-line-dot")).toBe("ring");
        expect(line.get("[data-line-count]").text()).toBe("3");

        await line.get("[data-line-count]").trigger("click");
        expect(view.emitted("count")).toEqual([[6]]);
        view.unmount();
    });

    it("keeps what was folded and opened until the tab is closed", async () => {
        const key = foldsKey("editor", "Thing.php");
        const first = await opened({ code: PHP, fileName: "Thing.php", foldsKey: key });

        await vi.waitFor(() => expect(folded(first.editor)).toEqual(["5-9"]));
        unfoldAll(first.editor);
        first.view.unmount();

        const again = await opened({ code: PHP, fileName: "Thing.php", foldsKey: key });

        await vi.waitFor(() => expect(again.view.find(".tok-keyword").exists()).toBe(true));
        expect(folded(again.editor)).toEqual([]);
        foldAll(again.editor);

        const chosen = folded(again.editor);

        again.view.unmount();

        const third = await opened({ code: PHP, fileName: "Thing.php", foldsKey: key });

        expect(folded(third.editor)).toEqual(chosen);
        third.view.unmount();
        forgetClosedFolds("editor", []);

        const afresh = await opened({ code: PHP, fileName: "Thing.php", foldsKey: key });

        await vi.waitFor(() => expect(folded(afresh.editor)).toEqual(["5-9"]));
        afresh.view.unmount();
    });
});
