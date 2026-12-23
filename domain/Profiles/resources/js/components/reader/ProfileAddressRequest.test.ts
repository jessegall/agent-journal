// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { AddressRequestData } from "@generated/types/profiles";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: ProfileAddressRequest } = await import("./ProfileAddressRequest.vue");

const action = (label: string) => ({
    label,
    href: `/actions/${label}`,
    method: "post",
    options: [],
    only: [],
    dialog: null,
    confirm: null,
    disabledReason: null,
    isDownload: false,
});

function mountRequest(changed: object = {}) {
    const request = {
        id: "request-1",
        requesterName: "Niels Costa",
        addresses: ["203.0.113.7:22"],
        reason: "Read the logs of the server.",
        allow: action("allow"),
        deny: action("deny"),
        ...changed,
    } as unknown as AddressRequestData;

    return mount(hosted(ProfileAddressRequest), { props: { request } });
}

describe("addresses an agent requested for a profile", () => {
    beforeEach(() => visit.mockClear());

    it("shows which, who and why, and decides through the page", async () => {
        const view = mountRequest();

        expect(view.text()).toContain("203.0.113.7:22");
        expect(view.text()).toContain("Niels Costa · Read the logs of the server.");

        await view.get("[data-address-allow]").trigger("click");
        await flushPromises();
        expect(visit.mock.calls[0]![0]).toBe("/actions/allow");
    });

    it("has no buttons for one who does not decide", () => {
        expect(mountRequest({ allow: null, deny: null }).find("button").exists()).toBe(false);
    });
});
