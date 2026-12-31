// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import type { VisitOptions } from "@inertiajs/core";
import { beforeEach, expect, it, vi } from "vitest";
import type { ExampleFrameData } from "@/generated/types/core";
import { translate } from "@shared/translate";

const { visit, open } = vi.hoisted(() => ({ visit: vi.fn(), open: vi.fn() }));

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    Link: { template: "<a><slot /></a>" },
    router: { visit },
}));
vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ open }) }));

const { default: ExampleFrame } = await import("./ExampleFrame.vue");

const DIALOG = { key: "automation.use-example-dialog", recordId: null, component: { path: "dialog" } };

function frame(useDialog: unknown) {
    const example = { closeHref: "/automations", useDialog } as unknown as ExampleFrameData;

    return mount(ExampleFrame, { props: { example }, slots: { default: "The page" } });
}

beforeEach(() => vi.clearAllMocks());

it("leaves the example before it opens the dialog that takes it over", async () => {
    const view = frame(DIALOG);

    await view.get("[data-example-use]").trigger("click");

    const [address, options] = visit.mock.calls[0] as [string, VisitOptions];

    expect(address).toBe("/automations");
    expect(open).not.toHaveBeenCalled();

    void options.onSuccess?.({} as never);

    expect(open).toHaveBeenCalledWith(DIALOG, { title: translate("core.frontend.example.use") });
});

it("offers no Use example for an example that is only to look at, and always a way back", () => {
    const view = frame(null);

    expect(view.find("[data-example-use]").exists()).toBe(false);
    expect(view.find("[data-example-close]").exists()).toBe(true);
});
