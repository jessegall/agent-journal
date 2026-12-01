// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import DeviceApproval from "./DeviceApproval.vue";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { post: () => undefined, on: () => () => undefined },
}));

function request(state: string, isBindingRevoked: boolean) {
    return {
        userCode: "ABCD-EFGH",
        projectLabel: "Shop",
        machineLabel: "Mac",
        scopes: [],
        expiresAt: "2026-11-29T21:00:00+00:00",
        journalOrigin: "https://journal.test",
        environmentLabel: "Main",
        state,
        isBindingRevoked,
    };
}

describe("approving a terminal", () => {
    it("offers Approve for a pending request with the code to compare and an empty outcome line", () => {
        const view = mount(DeviceApproval, { props: { request: request("pending", false) } });

        expect(view.get("[data-device-code]").text()).toBe("ABCD-EFGH");
        expect(view.find("[data-device-approve]").exists()).toBe(true);
        expect(view.get("[data-device-outcome]").text()).toBe("");
    });

    it("says an approved request is approved and offers no Approve", () => {
        const view = mount(DeviceApproval, { props: { request: request("approved", false) } });

        expect(view.get("[data-device-outcome]").text()).toContain("Approved.");
        expect(view.find("[data-device-approve]").exists()).toBe(false);
    });

    it("shows neither code nor device for a revoked request and leads back to Settings", () => {
        const view = mount(DeviceApproval, { props: { request: request("pending", true) } });

        expect(view.find("[data-device-code]").exists()).toBe(false);
        expect(view.text()).toContain("Return to Settings");
    });

    it("offers Return to Settings for an expired request", () => {
        const view = mount(DeviceApproval, { props: { request: request("expired", false) } });

        expect(view.get("[data-device-outcome]").text()).toContain("Expired");
        expect(view.text()).toContain("Return to Settings");
    });

    it("says an unknown code finds no request", () => {
        const view = mount(DeviceApproval, { props: { request: null } });

        expect(view.find("[data-device-missing]").exists()).toBe(true);
    });
});
