// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ProfileAccessData, ProfileAddressData } from "@generated/types/profiles";

const posts: { access: ProfileAccessData }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (_url: string, data: { access: ProfileAccessData }) => posts.push(data) },
}));

const { mountInProfile } = await import("../../testing/profileHost");
const { default: ProfileAddresses } = await import("./ProfileAddresses.vue");

const SERVER = { address: "203.0.113.7", port: 22 };
const DATABASE = { address: "db.example.com", port: 5432 };

function mountAddresses(addresses: ProfileAddressData[]) {
    const access: ProfileAccessData = {
        tools: ["read"],
        journalTools: [],
        folders: [],
        canDispatchSubagents: false,
        canDispatchNativeSubagents: false,
        grants: {},
        addresses,
    };

    return mountInProfile(ProfileAddresses, { access }).view;
}

describe("the addresses a profile may reach", () => {
    beforeEach(() => (posts.length = 0));

    it("adds an address with its port and keeps the rest of the access", async () => {
        const view = mountAddresses([SERVER]);

        await view.get("[data-profile-entry-open]").trigger("click");

        const [address, port] = view.findAll("input");

        await address?.setValue("db.example.com");
        await port?.setValue("5432");
        await port?.trigger("keydown.enter");

        expect(posts).toHaveLength(1);
        expect(posts[0]?.access.tools).toEqual(["read"]);
        expect(posts[0]?.access.addresses).toEqual([SERVER, { address: "db.example.com", port: "5432" }]);
    });

    it("removes the one address of its row", async () => {
        const view = mountAddresses([SERVER, DATABASE]);

        await view.get("[data-profile-address] button").trigger("click");

        expect(posts[0]?.access.addresses).toEqual([DATABASE]);
    });
});
