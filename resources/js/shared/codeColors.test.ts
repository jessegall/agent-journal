// @vitest-environment happy-dom
import { describe, expect, it } from "vitest";
import { colorCode, coloredLines, plainLines } from "./codeColors";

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
        ["sh", 'echo "hi" # note', "tok-comment"],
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

    it("colours the command of each line of a shell, and not the words behind it", async () => {
        const root = renderedText('<pre><code class="language-sh"></code></pre>');
        root.querySelector("code")!.textContent = [
            "docker compose up -d && cd journal",
            "APP_ENV=testing ./vendor/bin/pint \\",
            "  app",
        ].join("\n");

        await colorCode(root);

        const commands = [...root.querySelectorAll(".tok-keyword")].map((word) => word.textContent);

        expect(commands).toEqual(["docker", "cd", "./vendor/bin/pint"]);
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

describe("coloredLines", () => {
    it("gives each line its pieces by the ending of the file, with every word kept", async () => {
        const code = "<?php\n\n/** The\n * note. */\nfinal class A {}";
        const lines = await coloredLines(code, "src/A.php");

        expect(lines.map((pieces) => pieces.map((piece) => piece.text).join("")).join("\n")).toBe(code);
        expect(lines[3]!.some((piece) => piece.classes.includes("tok-comment"))).toBe(true);
        expect(lines[4]!.some((piece) => piece.classes.includes("tok-keyword"))).toBe(true);
    });

    it("leaves a file it has no grammar for plain", async () => {
        expect(await coloredLines("a\nb", "notes.txt")).toEqual(plainLines("a\nb"));
    });
});
