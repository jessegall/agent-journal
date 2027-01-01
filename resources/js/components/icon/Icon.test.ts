// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Note from "../../../../tests/Fixtures/Packages/test-extension/resources/js/exports/icons/Note.vue";
import Icon, { type IconName } from "./Icon.vue";
import { extensionIcons, iconsByName } from "./extensionIcons";

// The fixture package stands outside vendor/, so its icon is handed in under the path it has once installed.
vi.mock("./extensionIcons", async (original) => {
    const actual = await original<typeof import("./extensionIcons")>();

    return { ...actual, extensionIcons: new Map() };
});

const shared = vi.hoisted(() => ({ providerIcons: undefined as Record<string, string> | undefined }));

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: shared }) }));

describe("Icon", () => {
    it.each(["ram", "journal"] as const)("draws the %s symbol at the requested size", (name) => {
        const icon = mount(Icon, { props: { name, size: 13 } });
        expect(icon.find("rect").exists()).toBe(true);
        expect(icon.find("path").exists()).toBe(true);
        expect(icon.attributes("style")).toContain("width: 13px");
        expect(icon.attributes("aria-hidden")).toBe("true");
    });

    it.each(["flask", "hammer", "server", "eye"] as const)("draws the %s symbol of a process type", (name) => {
        const icon = mount(Icon, { props: { name, size: 13 } });
        expect(icon.find("svg").element.children.length).toBeGreaterThan(0);
        expect(icon.attributes("aria-hidden")).toBe("true");
    });
});

describe("a brand icon", () => {
    it("is drawn by the picture the journal keeps of its provider, and as a drawing without one", async () => {
        shared.providerIcons = { gitlab: "/integrations/icons/1" };

        expect(
            mount(Icon, { props: { name: "gitlab" } })
                .find("img")
                .attributes("src"),
        ).toBe("/integrations/icons/1");
        expect(
            mount(Icon, { props: { name: "sentry" } })
                .find("svg")
                .exists(),
        ).toBe(true);
    });

    it("is no function of the empty list a journal without pictures sends", () => {
        shared.providerIcons = [] as unknown as Record<string, string>;

        expect(
            mount(Icon, { props: { name: "filter" } })
                .find("img")
                .exists(),
        ).toBe(false);
        expect(
            mount(Icon, { props: { name: "filter" } })
                .find("svg")
                .exists(),
        ).toBe(true);
    });
});

describe("an extension's icon", () => {
    const found = iconsByName({
        "../../../../vendor/journal/test-extension/resources/js/exports/icons/Note.vue": { default: Note },
    });
    found.forEach((component, name) => extensionIcons.set(name, component));

    const named = "test-extension:note";

    it("is drawn by the component its package brings, at the requested size", () => {
        const icon = mount(Icon, { props: { name: named, size: 13 } });

        expect(icon.attributes("style")).toContain("width: 13px");
        expect(icon.find("svg").classes()).toContain("size-full");
        expect(icon.find("svg").attributes("aria-hidden")).toBe("true");
        expect(icon.find("svg").element.innerHTML).toContain("M3 2.5h7l3 3v8H3z");
    });

    it("carries the state of its record", () => {
        const icon = mount(Icon, { props: { name: named, state: "cancelled" } });

        expect(icon.find("[data-icon-state]").classes()).toContain("text-text-4");
        expect(icon.findAll("svg")).toHaveLength(2);
    });

    it.each(["test-extension:nothing", "gone-package:note", "nothing"] as const)(
        "falls back to the icon of a record for %s",
        (name) => {
            const icon = mount(Icon, { props: { name: name as IconName, size: 13 } });
            const record = mount(Icon, { props: { name: "records", size: 13 } });

            expect(icon.html()).toBe(record.html());
        },
    );
});
