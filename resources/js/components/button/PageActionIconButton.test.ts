// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { PageActionData } from "@/generated/types/core";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: PageActionIconButton } = await import("./PageActionIconButton.vue");

const pin: PageActionData = {
    label: "Pin",
    icon: null,
    href: "/actions/pin",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    adds: null,
    key: "pin",
};

describe("PageActionIconButton", () => {
    it("is named by its action and runs it through the page", async () => {
        const shown = mount(hosted(PageActionIconButton), { props: { action: pin, icon: "pin" } });

        expect(shown.get("button").attributes("aria-label")).toBe("Pin");

        await shown.get("button").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/pin");
    });
});
