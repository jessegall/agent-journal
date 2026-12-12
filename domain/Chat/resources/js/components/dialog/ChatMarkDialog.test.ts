// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatMarkDialog from "./ChatMarkDialog.vue";

const mark = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "mark" as const,
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    author: {
        name: "Ada",
        initials: "A",
        mark: { label: "Claude", markUrl: "/marks/claude.svg", hasBrandColours: true as const },
    },
    isByViewer: false,
    text: "Saved memory 7",
    html: "Saved memory 7",
    at: "2026-12-11T15:00:00+00:00",
    icon: "bulb" as const,
    details: [{ label: "Memory", value: "Keep the tests fast" }],
    replyTo: null,
    isRead: false,
    attachments: [],
    question: null,
    reactions: [],
};

describe("ChatMarkDialog", () => {
    it("shows the mark as its title with when it happened and each detail under its label", () => {
        const dialog = mount(ChatMarkDialog, { props: { mark, whenLabel: "When" }, attachTo: document.body });

        expect(document.body.textContent).toContain("Saved memory 7");
        expect(document.querySelector("[data-chat-mark-dialog]")?.textContent).toContain("When");
        expect(document.querySelector("[data-chat-mark-detail]")?.textContent).toContain("Keep the tests fast");

        dialog.unmount();
    });
});
