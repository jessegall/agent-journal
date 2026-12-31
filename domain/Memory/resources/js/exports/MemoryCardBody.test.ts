// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import MemoryCardBody from "./MemoryCardBody.vue";

describe("MemoryCardBody", () => {
    it("shows the whole text of the memory", () => {
        const card = {
            label: "Memory 7",
            title: "Run",
            icon: "bulb" as const,
            badge: { label: "Weight 9", tone: "good" as const, href: null },
            status: "open" as const,
            href: "/memories/7",
            body: { owner: "Memory", path: "exports/MemoryCardBody" },
            contextMenu: null,
            iconStatus: null,
            action: null,
            isActionForWriters: false,
            text: "Run only the domain tests.\nThen the engine.",
        };

        const shown = mount(MemoryCardBody, { props: { card } });

        expect(shown.get("[data-memory-card-text]").text()).toBe(card.text);
    });
});
