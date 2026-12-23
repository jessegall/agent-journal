// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (_url: string, data: unknown) => posts.push({ data }) } }));

const { mountInProfile } = await import("../../testing/profileHost");
const { default: ProfileSubagents } = await import("./ProfileSubagents.vue");

function accessWith(journal: boolean, native: boolean) {
    return {
        tools: [],
        journalTools: [],
        folders: [],
        grants: {},
        addresses: [],
        canOpenAddresses: false,
        canDispatchSubagents: journal,
        canDispatchNativeSubagents: native,
    };
}

describe("the subagent switches of a profile", () => {
    beforeEach(() => (posts.length = 0));

    it("keeps native subagents off while journal subagents are off", () => {
        const view = mountInProfile(ProfileSubagents, { access: accessWith(false, false) }).view;

        expect(view.get("[data-profile-native-subagents]").attributes("disabled")).toBeDefined();
    });

    it("turns native subagents off with journal subagents", async () => {
        const view = mountInProfile(ProfileSubagents, { access: accessWith(true, true) }).view;

        await view.get("[data-profile-journal-subagents]").trigger("click");

        expect(posts).toEqual([{ data: { access: { ...accessWith(false, false) } } }]);
    });
});
