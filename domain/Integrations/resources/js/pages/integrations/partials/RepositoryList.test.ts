// @vitest-environment happy-dom
import type { IntegrationsPage } from "@generated/types/integrations";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import RepositoryList from "./RepositoryList.vue";

type RepositoryPageData = NonNullable<IntegrationsPage["repositories"]>;

const page: RepositoryPageData = {
    repositories: [
        { id: "9000", fullName: "octo-owner/shop", isPrivate: true, description: null, updatedAt: null },
        { id: "9001", fullName: "octo-owner/notes", isPrivate: false, description: null, updatedAt: null },
    ],
    words: "",
    page: 1,
    hasNextPage: true,
};

describe("the repository list", () => {
    it("lists each repository, marks the private ones and reads GitHub's next page at the list's bottom", async () => {
        const view = mount(RepositoryList, { props: { page } });

        expect(view.get("[data-github-repository='octo-owner/shop']").text()).toContain("Private");
        expect(view.get("[data-github-repository='octo-owner/notes']").text()).not.toContain("Private");
        await view.get("[data-list-end-load]").trigger("click");
        expect(view.emitted("read")).toEqual([[2, ""]]);
    });
});
