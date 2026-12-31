// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { MenuData } from "@/generated/types/core";
import type { MenuBindingInput } from "@shared/menuActions";
import FileTab from "./FileTab.vue";

const bound = vi.hoisted(() => ({ read: null as unknown as () => MenuBindingInput }));

vi.mock("@shared/useContextMenu", () => ({
    useMenuTarget: (read: () => MenuBindingInput) => {
        bound.read = read;

        return { mark: "instance/tab" };
    },
}));

const items = (...keys: string[]) => keys.map((key) => ({ key }));

const menu = {
    key: "code.tab",
    groups: [{ key: "close", items: items("close", "closeOthers", "closeLeft", "closeRight", "closeAll") }],
} as unknown as MenuData;

function keysFor(path: string, paths: string[]): string[] {
    mount(FileTab, { props: { path, paths, label: path, menu } });

    return bound.read().menu!.groups[0].items.map(({ key }) => key);
}

describe("the menu of a file's tab", () => {
    it.each([
        ["a.ts", ["a.ts", "b.ts"], ["close", "closeOthers", "closeRight", "closeAll"]],
        ["b.ts", ["a.ts", "b.ts"], ["close", "closeOthers", "closeLeft", "closeAll"]],
        ["a.ts", ["a.ts"], ["close", "closeAll"]],
    ])("leaves out what does nothing on %s of %j", (path, paths, expected) => {
        expect(keysFor(path, paths)).toEqual(expected);
    });

    it("is about its own file, and marks the tab it opens on", () => {
        const view = mount(FileTab, { props: { path: "b.ts", paths: ["a.ts", "b.ts"], label: "b.ts", menu } });

        expect(bound.read().subject).toBe("b.ts");
        expect(view.get('[data-context-menu="instance/tab"]').text()).toBe("b.ts");
    });
});
