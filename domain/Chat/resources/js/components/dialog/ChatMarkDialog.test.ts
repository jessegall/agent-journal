// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatMarkDialog from "./ChatMarkDialog.vue";

const mark = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "mark" as const,
    contextMenu: "chat.mark/m1",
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
    delivery: { state: "read" as const, label: "Read", isRead: true },
    attachments: [],
    card: null,
    position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    reactions: [],
    segments: [],
    textBlocks: [],
};

describe("ChatMarkDialog", () => {
    it("shows the mark as its title with when it happened and each detail under its label", () => {
        const dialog = mount(ChatMarkDialog, {
            props: { mark, whenLabel: "When", segmentsLabel: "Each part" },
            attachTo: document.body,
        });

        expect(document.body.textContent).toContain("Saved memory 7");
        expect(document.querySelector("[data-chat-mark-dialog]")?.textContent).toContain("When");
        expect(document.querySelector("[data-chat-mark-detail]")?.textContent).toContain("Keep the tests fast");

        dialog.unmount();
    });

    it("lists each segment of a shell call with how long it ran, a running mark and a failed exit code", () => {
        const segments = [
            { text: "npm ci", isRunning: false, milliseconds: 2100, exitCode: 0 },
            { text: "npm test", isRunning: false, milliseconds: 850, exitCode: 1 },
            { text: "tee log.txt", isRunning: true, milliseconds: null, exitCode: null },
        ];
        const dialog = mount(ChatMarkDialog, {
            props: { mark: { ...mark, segments }, whenLabel: "When", segmentsLabel: "Each part" },
            attachTo: document.body,
        });

        const rows = [...document.querySelectorAll("[data-chat-shell-segment]")].map((row) =>
            [...row.querySelectorAll("span")].map((cell) => cell.textContent).join(" "),
        );
        expect(rows).toEqual(["npm ci 2.1 s", "npm test 850 ms · exit 1", "tee log.txt running"]);

        dialog.unmount();
    });
});
