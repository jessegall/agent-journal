// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ router: { reload: vi.fn() } }));

const { default: RepositoryPicker } = await import("./RepositoryPicker.vue");

describe("RepositoryPicker", () => {
    it("lists what the search found, marked private", () => {
        const picker = mount(RepositoryPicker, {
            props: {
                accountId: "account-1",
                search: {
                    matches: [
                        { path: "jessegall/workflows", address: "https://github.com/jessegall/workflows.git", isPrivate: true },
                    ],
                    failure: null,
                },
            },
        });

        expect(picker.get('[data-repository="jessegall/workflows"]').text()).toContain("Private");
        expect(picker.find("[data-repository-search-failure]").exists()).toBe(false);
    });

    it("says why a search failed instead of showing nothing", () => {
        const reason = "The github integration changed since you approved it.";
        const picker = mount(RepositoryPicker, { props: { accountId: "account-1", search: { matches: [], failure: reason } } });

        expect(picker.get("[data-repository-search-failure]").text()).toBe(reason);
    });
});
