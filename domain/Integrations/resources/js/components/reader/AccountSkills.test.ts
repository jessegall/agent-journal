// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import AccountSkills from "./AccountSkills.vue";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { post: (...given: unknown[]) => post(...given) },
    usePage: () => ({ props: {} }),
}));

const skills = {
    account: "acct",
    skills: [
        {
            id: "s1",
            name: "Voice notes",
            href: "/skills/s1",
            saveHref: "/save/s1",
            triggerVersion: 3,
            triggers: [{ key: "message.word", words: ["memo"] }],
            pairings: [],
        },
    ],
    actions: [
        { label: "Any action", action: null },
        { label: "Send", action: "send" },
    ],
};

describe("AccountSkills", () => {
    beforeEach(() => post.mockReset());

    it("saves the chosen skill with its own rows, a row for this account and its version", async () => {
        const wrapper = mount(AccountSkills, { props: { skills } });

        await wrapper.find("[data-account-skill-add]").trigger("click");
        await wrapper.find("[data-account-skill-offer]").trigger("click");
        await wrapper.find("[data-account-skill-save]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/save/s1");
        expect(post.mock.calls[0][1]).toEqual({
            triggers: [
                { key: "message.word", words: ["memo"] },
                { key: "integration.before", account: "acct" },
            ],
            triggerVersion: 3,
        });
    });
});
