// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { PageActionData } from "@/generated/types/core";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {} }),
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
    key: "pin",
};

describe("PageActionIconButton", () => {
    it("is named by its action, runs it through the page and says it was chosen", async () => {
        const shown = mount(hosted(PageActionIconButton), { props: { action: pin, icon: "pin", pressed: true } });

        expect(shown.get("button").attributes("aria-label")).toBe("Pin");
        expect(shown.get("button").attributes("aria-pressed")).toBe("true");

        await shown.get("button").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/pin");
        expect(shown.findComponent(PageActionIconButton).emitted("chosen")).toHaveLength(1);
    });
});
