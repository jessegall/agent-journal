// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { PageActionData, ReaderPillData } from "@/generated/types/core";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
}));

const { default: ReaderPill } = await import("./ReaderPill.vue");

function action(label: string): PageActionData {
    return { label, href: "/chats/1", method: "get", dialog: null, confirm: null, only: [] } as never;
}

function drawn(pill: Partial<ReaderPillData>, isLine = false) {
    const given: ReaderPillData = {
        title: "Chat",
        actions: [action("Open chat"), action("Open agent")],
        value: "Spring stock",
        detail: "Wren",
        icon: null,
        mark: null,
        emptyLabel: null,
        ...pill,
    };

    return mount(hosted(ReaderPill), { attachTo: document.body, props: { pill: given, isLine } }).get(
        "[data-reader-pill]",
    );
}

it("shows its name, value and detail on a button, and on a line the value at the end alone", () => {
    expect(drawn({}).get("button").text()).toBe("ChatSpring stockWren");
    expect(drawn({}, true).text()).toBe("ChatSpring stock");
    expect(drawn({}, true).get("button").text()).toBe("Spring stock");
});

it("shows what it does while it has no value yet", () => {
    const unset = { title: "Shared", emptyLabel: "Share", value: null, detail: null, actions: [action("Share…")] };

    expect(drawn(unset).text()).toBe("Share");
    expect(drawn(unset, true).text()).toBe("SharedShare");
});
