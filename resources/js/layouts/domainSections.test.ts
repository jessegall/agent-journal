import { describe, expect, it } from "vitest";
import { sectionsFor } from "./domainSections";
import { domainOwnerOf } from "@shared/domainOwner";

describe("sectionsFor", () => {
    it("loads no part of a domain that does not run", () => {
        expect(sectionsFor("frame", [])).toEqual([]);
        expect(sectionsFor("shell", ["Missing"])).toEqual([]);
        expect(sectionsFor("shell-footer", ["Missing"])).toEqual([]);
    });

    it("names the owner of a domain path, core domains included", () => {
        expect(domainOwnerOf("../../../domain/Core/Inboxes/resources/js/layouts/FrameSection.vue")).toBe(
            "Core/Inboxes",
        );
        expect(domainOwnerOf("../../../domain/Notes/resources/js/menuActions.ts")).toBe("Notes");
    });

    it("names the owner of a package's path after the package", () => {
        const page = "resources/js/pages/Index.vue";

        expect(domainOwnerOf(`../../../vendor/acme/notes/${page}`)).toBe("Notes");
        expect(domainOwnerOf(`../../../vendor/acme/box-labels/${page}`)).toBe("BoxLabels");
    });

    it("names the owner of a domain inside a package of several after both", () => {
        const page = "resources/js/pages/Index.vue";

        expect(domainOwnerOf(`../../../vendor/acme/test-library/domain/Shelves/${page}`)).toBe(
            "TestLibrary/Shelves",
        );
    });
});
