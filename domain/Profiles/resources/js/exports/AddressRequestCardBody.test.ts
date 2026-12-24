// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { AddressRequestCardData } from "@generated/types/profiles";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: AddressRequestCardBody } = await import("./AddressRequestCardBody.vue");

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

function mountCard(allow: object | null, deny: object | null) {
    const card = {
        request: { reason: "Read the logs of the server.", allow, deny },
    } as unknown as AddressRequestCardData;

    return mount(hosted(AddressRequestCardBody), { props: { card } });
}

describe("the card of addresses an agent requested", () => {
    it("shows why and denies through the page", async () => {
        const view = mountCard(action("allow"), action("deny"));

        expect(view.get("[data-address-reason]").text()).toBe("Read the logs of the server.");

        await view.get("[data-address-deny]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0]![0]).toBe("/actions/deny");
    });

    it("has no buttons once it is decided", () => {
        expect(mountCard(null, null).find("button").exists()).toBe(false);
    });
});
