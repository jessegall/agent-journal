// @vitest-environment happy-dom
import { describe, expect, it } from "vitest";
import { colorCode } from "./codeColors";

function renderedText(html: string): HTMLElement {
    const root = document.createElement("div");

    root.innerHTML = html;

    return root;
}

describe("colorCode", () => {
    it.each([
        ["php", "<?php\n// note\n$a = 'x';", "tok-comment"],
        ["ts", "const a: number = 1;", "tok-keyword"],
        ["vue", "<template><b>x</b></template>", "tok-typeName"],
        ["sh", "echo \"hi\" # note", "tok-comment"],
        ["sql", "SELECT 1 FROM t", "tok-keyword"],
        ["json", '{"a": 1}', "tok-number"],
        ["yaml", "a: 1 # note", "tok-comment"],
        ["diff", "+added\n-removed", "tok-inserted"],
    ])("colours %s and keeps its text", async (language, code, expected) => {
        const root = renderedText(`<pre><code class="language-${language}"></code></pre>`);
        root.querySelector("code")!.textContent = code;

        await colorCode(root);

        expect(root.querySelector(`code .${expected}`)).not.toBeNull();
        expect(root.querySelector("code")!.textContent).toBe(code);
    });

    it("leaves a language it has no grammar for plain", async () => {
        const root = renderedText('<pre><code class="language-cobol">MOVE A TO B</code></pre>');

        await colorCode(root);

        expect(root.querySelector("code span")).toBeNull();
        expect(root.querySelector("code")!.textContent).toBe("MOVE A TO B");
    });

    it("colours a block once", async () => {
        const root = renderedText('<pre><code class="language-sql">SELECT 1</code></pre>');

        await colorCode(root);
        const first = root.querySelector("code")!.innerHTML;
        await colorCode(root);

        expect(root.querySelector("code")!.innerHTML).toBe(first);
    });
});
