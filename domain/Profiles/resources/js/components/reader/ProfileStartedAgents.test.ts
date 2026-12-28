// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (_url: string, data: unknown) => posts.push({ data }) } }));

const { mountInProfile } = await import("@domain/profiles/testing/profileHost");
const { default: ProfileStartedAgents } = await import("./ProfileStartedAgents.vue");

function accessWith(journal: boolean, native: boolean) {
    return {
        tools: [],
        journalTools: [],
        folders: [],
        grants: {},
        addresses: [],
        canOpenAddresses: false,
        onlyReads: false,
        canStartAgents: journal,
        canStartNativeAgents: native,
    };
}

describe("the child switches of a profile", () => {
    beforeEach(() => (posts.length = 0));

    it("keeps native children off while journal children are off", () => {
        const view = mountInProfile(ProfileStartedAgents, { access: accessWith(false, false) }).view;

        expect(view.get("[data-profile-native-started-agent]").attributes("disabled")).toBeDefined();
    });

    it("turns native children off with journal children", async () => {
        const view = mountInProfile(ProfileStartedAgents, { access: accessWith(true, true) }).view;

        await view.get("[data-profile-journal-started-agent]").trigger("click");

        expect(posts).toEqual([{ data: { access: { ...accessWith(false, false) } } }]);
    });
});
