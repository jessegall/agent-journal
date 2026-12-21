// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { DocumentCardData } from "@generated/types/documents";
import DocumentCardBody from "./DocumentCardBody.vue";

describe("DocumentCardBody", () => {
    it("shows its line, and nothing without one", () => {
        const written = mount(DocumentCardBody, { props: { card: { start: "Wrote the fix." } as DocumentCardData } });
        const empty = mount(DocumentCardBody, { props: { card: { start: "" } as DocumentCardData } });

        expect(written.get("[data-document-card-start]").text()).toBe("Wrote the fix.");
        expect(empty.find("p").exists()).toBe(false);
    });
});
