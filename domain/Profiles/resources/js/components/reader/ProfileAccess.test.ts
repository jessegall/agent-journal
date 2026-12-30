// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import type { ProfileAccessData } from "@generated/types/profiles";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (_url: string, data: unknown) => posts.push({ data }) },
    usePage: () => ({ props: {} }),
}));

const { mountInProfile } = await import("@domain/profiles/testing/profileHost");
const { default: ProfileAccess } = await import("./ProfileAccess.vue");

const CHOICES = { tools: [], journalTools: [], grants: [] };

function accessWith(onlyReads: boolean): ProfileAccessData {
    return {
        tools: [],
        journalTools: [],
        folders: [],
        grants: {},
        addresses: [],
        canOpenAddresses: false,
        onlyReads,
        onlyCommits: false,
        canStartAgents: false,
        canStartNativeAgents: false,
    };
}

it("lets the agents of a profile only read, which then change no folder", async () => {
    const view = mountInProfile(ProfileAccess, { access: accessWith(false), choices: CHOICES }).view;

    expect(view.text()).toContain("All folders");

    await view.get("[data-profile-only-reads]").trigger("click");

    expect(posts).toEqual([{ data: { access: accessWith(true) } }]);

    const reading = mountInProfile(ProfileAccess, { access: accessWith(true), choices: CHOICES }).view;

    expect(reading.text()).not.toContain("All folders");
});
