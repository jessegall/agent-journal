// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { CodeBlockData } from "@/generated/types/core";
import { shell } from "@shared/testing/shellTesting";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { reload: (...given: unknown[]) => reload(...given) },
}));

const { default: CodeBlock } = await import("./CodeBlock.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const CODE = "first();\n  second();\n";
const BLOCK: CodeBlockData = {
    key: "document:d1#1",
    code: CODE,
    language: null,
    firstLine: null,
    menu: {
        key: "code",
        subject: "document:d1#1",
        forms: [],
        groups: [
            {
                key: "clipboard",
                items: [
                    {
                        key: "copy-code",
                        label: "Copy code",
                        icon: "copy",
                        action: {
                            type: "copy-text",
                            text: CODE,
                        } as CodeBlockData["menu"]["groups"][number]["items"][number]["action"],
                        items: [],
                        disabledReason: null,
                        dangerous: false,
                        shortcut: null,
                        display: null,
                    },
                ],
            },
        ],
    },
};

describe("CodeBlock", () => {
    it("copies its code from the bar, without dots while its menu holds only Copy", async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        vi.stubGlobal("navigator", { ...navigator, clipboard: { writeText } });
        const view = mount(menuHosted(CodeBlock), { attachTo: document.body, props: { block: BLOCK } });

        await view.get("[data-code-bar] [data-copy-button]").trigger("click");

        expect(writeText).toHaveBeenCalledWith(CODE);
        expect(view.find("[data-item-menu]").exists()).toBe(false);
        view.unmount();
        vi.unstubAllGlobals();
    });

    it("draws its code as it stands, marks itself and opens its ready menu from its dots without a read", async () => {
        const [clipboard] = BLOCK.menu.groups;
        const menu = { ...BLOCK.menu, groups: [clipboard, { ...clipboard, key: "more" }] };
        const view = mount(menuHosted(CodeBlock), {
            attachTo: document.body,
            props: { block: { ...BLOCK, menu } },
        });

        expect(view.get("code").element.textContent).toBe(CODE);
        expect(view.get("[data-code-block]").attributes("data-context-menu")).toMatch(/^instance\//);

        await view.get("[data-item-menu]").trigger("click");

        expect(reload).not.toHaveBeenCalled();
        view.unmount();
    });

    it("colours code in the language it names and holds no control for its colours", async () => {
        const block = { ...BLOCK, code: "SELECT 1", language: "sql" };
        const view = mount(menuHosted(CodeBlock), { attachTo: document.body, props: { block } });

        await vi.waitFor(() => expect(view.find("code .tok-keyword").exists()).toBe(true));

        expect(view.find("code").text()).toBe("SELECT 1");
        expect(view.find('[aria-label="Code colors"]').exists()).toBe(false);
        view.unmount();
    });

    it("numbers code of a file from the line it starts at and folds it past six lines", async () => {
        const code = "1\n2\n3\n4\n5\n6\n7\n8\n";
        const view = mount(menuHosted(CodeBlock), { props: { block: { ...BLOCK, code, firstLine: 30 } } });

        expect(view.findAll("[data-code-line]").map((line) => line.attributes("data-number"))).toHaveLength(6);
        expect(view.get("[data-code-line]").attributes("data-number")).toBe("30");

        await view.get("[data-code-fold]").trigger("click");

        expect(view.findAll("[data-code-line]")).toHaveLength(8);
        view.unmount();
    });
});
