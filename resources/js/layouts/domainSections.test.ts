import { describe, expect, it } from "vitest";
import { sectionsFor } from "./domainSections";
import { domainOwnerOf } from "@shared/domainOwner";

describe("sectionsFor", () => {
    it("loads no part of a domain that does not run", () => {
        expect(sectionsFor("frame", [])).toEqual([]);
        expect(sectionsFor("shell", ["Missing"])).toEqual([]);
    });

    it("names the owner of a domain path, core domains included", () => {
        expect(domainOwnerOf("../../../domain/Core/Inboxes/resources/js/layouts/FrameSection.vue")).toBe(
            "Core/Inboxes",
        );
        expect(domainOwnerOf("../../../domain/Notes/resources/js/menuActions.ts")).toBe("Notes");
    });
});
