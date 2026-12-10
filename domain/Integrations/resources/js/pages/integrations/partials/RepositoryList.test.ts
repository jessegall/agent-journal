// @vitest-environment happy-dom
import type { IntegrationsPage } from "@generated/types/integrations";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import RepositoryList from "./RepositoryList.vue";

// Inertia's infinite scroll reads further pages itself; here it only draws what it holds.
vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: { props: ["as"], template: "<ul><slot /></ul>" },
}));

type RepositoryPageData = IntegrationsPage["repositories"];

const page: RepositoryPageData = {
    repositories: [
        { id: "9000", fullName: "octo-owner/shop", isPrivate: true, description: null, updatedAt: null },
        { id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null },
    ],
    words: "",
    page: 1,
    hasNextPage: true,
    nextPage: 2,
};

describe("the repository list", () => {
    it("lists each repository and marks the private ones", () => {
        const view = mount(RepositoryList, { props: { page } });

        expect(view.get("[data-github-repository='octo-owner/shop']").text()).toContain("Private");
        expect(view.get("[data-github-repository='octo-owner/notes']").text()).not.toContain("Private");
    });
});
