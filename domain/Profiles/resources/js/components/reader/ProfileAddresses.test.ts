// @vitest-environment happy-dom
import { flushPromises, type VueWrapper } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ProfileAccessData, ProfileAddressData } from "@generated/types/profiles";
import { translate } from "@shared/translate";

type Visit = { onSuccess: () => void; onError: (errors: Record<string, string>) => void; onFinish: () => void };

const posts: { access: ProfileAccessData }[] = [];
const visits: Visit[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: {
        post: (_url: string, data: { access: ProfileAccessData }, visit: Visit) => {
            posts.push(data);
            visits.push(visit);
        },
    },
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
        canStartAgents: false,
        canStartNativeAgents: false,
        grants: {},
        addresses,
        canOpenAddresses: false,
        onlyReads: false,
        onlyCommits: false,
    };

    return mountInProfile(ProfileAddresses, { access }).view;
}

async function write(view: VueWrapper, address: string, port: string): Promise<void> {
    await view.get("[data-add-entry-open]").trigger("click");

    const [addressField, portField] = view.findAll("input");

    await addressField!.setValue(address);
    await portField!.setValue(port);
    await portField!.trigger("keydown.enter");
}

function written(view: VueWrapper): string[] {
    return view.findAll("input").map((input) => input.element.value);
}

describe("the addresses a profile may reach", () => {
    beforeEach(() => {
        posts.length = 0;
        visits.length = 0;
    });

    it("adds an address with its port and keeps the rest of the access", async () => {
        const view = mountAddresses([SERVER]);

        await write(view, "db.example.com", "5432");

        expect(posts).toHaveLength(1);
        expect(posts[0]?.access.tools).toEqual(["read"]);
        expect(posts[0]?.access.addresses).toEqual([SERVER, { address: "db.example.com", port: "5432" }]);
    });

    it("takes the port from an address that holds it", async () => {
        const view = mountAddresses([]);

        await write(view, "45.136.215.178:22", "");

        expect(posts[0]?.access.addresses).toEqual([{ address: "45.136.215.178", port: "22" }]);
        expect(written(view)).toEqual(["45.136.215.178", "22"]);
    });

    it("names a missing port and saves nothing", async () => {
        const view = mountAddresses([]);

        await write(view, "45.136.215.178", "");

        const port = translate("profiles.frontend.profile_addresses.port");

        expect(posts).toEqual([]);
        expect(view.get("[data-add-entry-missing]").text()).toBe(
            translate("core.frontend.add_entry.missing", { field: port }),
        );
    });

    it("keeps what was written when it is refused, and closes once it is saved", async () => {
        const view = mountAddresses([]);

        await write(view, "10.0.0.1", "22");
        visits[0]!.onError({ "access.addresses.0.address": "A private address stays closed." });
        visits[0]!.onFinish();
        await flushPromises();

        expect(view.text()).toContain("A private address stays closed.");
        expect(written(view)).toEqual(["10.0.0.1", "22"]);

        await view.findAll("input")[0]!.setValue("203.0.113.7");
        await view.findAll("input")[0]!.trigger("keydown.enter");
        visits[1]!.onSuccess();
        await flushPromises();

        expect(posts[1]?.access.addresses).toEqual([{ address: "203.0.113.7", port: "22" }]);
        expect(view.find("[data-add-entry]").exists()).toBe(false);
    });

    it("removes the one address of its row", async () => {
        const view = mountAddresses([SERVER, DATABASE]);

        await view.get("[data-profile-address] button").trigger("click");

        expect(posts[0]?.access.addresses).toEqual([DATABASE]);
    });

    it("lets the agents open addresses and keeps the rest of the access", async () => {
        const view = mountAddresses([SERVER]);

        await view.get("[data-profile-open-addresses]").trigger("click");

        expect(posts[0]?.access.canOpenAddresses).toBe(true);
        expect(posts[0]?.access.addresses).toEqual([SERVER]);
    });
});
