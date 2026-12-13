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

const CODE = ["first();", "  second();", ""].join("\n");
const BLOCK: CodeBlockData = {
    key: "document:d1#1",
    code: CODE,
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
    it("draws its code as it stands, marks itself and opens its ready menu from its dots without a read", async () => {
        const view = mount(menuHosted(CodeBlock), { attachTo: document.body, props: { block: BLOCK } });

        expect(view.get("code").element.textContent).toBe(CODE);
        expect(view.get("[data-code-block]").attributes("data-context-menu")).toMatch(/^instance\//);

        await view.get("[data-item-menu]").trigger("click");

        expect(reload).not.toHaveBeenCalled();
        view.unmount();
    });
});
