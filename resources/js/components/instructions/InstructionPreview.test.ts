// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import InstructionPreview from "@components/instructions/InstructionPreview.vue";

const preview = {
    agents: [
        {
            value: "01JA",
            label: "Ada",
            parentValue: null,
            note: null,
            isUnavailable: false,
            dangerSubmit: null,
            icon: null,
            dialog: null,
        },
    ],
    agentId: "01JA",
    access: "Shown with the access of Ada.",
    pieces: [
        {
            key: "access",
            label: "Access",
            source: "The journal",
            size: "1 KB",
            text: "Ask first.",
            isFile: false,
        },
        {
            key: "CLAUDE.md",
            label: "CLAUDE.md",
            source: "The project",
            size: "2 KB",
            text: "# Rules",
            isFile: true,
        },
    ],
    size: "3 KB",
    tooLongNote: "Shorten one of these: CLAUDE.md.",
    notes: ["Skill 3, Deploy, is replaced by the project's own."],
};

describe("InstructionPreview", () => {
    it("draws the pieces in reading order with their source and size, and what to shorten", () => {
        const view = mount(InstructionPreview, { props: { preview } });
        const pieces = view.findAll("[data-instruction-piece]");

        expect(pieces.map((piece) => piece.find("span").text())).toEqual(["Access", "CLAUDE.md"]);
        expect(pieces[1]?.text()).toContain("The project");
        expect(pieces[1]?.get("pre").text()).toBe("# Rules");
        expect(view.text()).toContain("Shorten one of these: CLAUDE.md.");
        expect(view.get("[data-preview-note]").text()).toContain("Skill 3, Deploy");
    });

    it("leaves the note out when the text fits", () => {
        const view = mount(InstructionPreview, { props: { preview: { ...preview, tooLongNote: null } } });

        expect(view.text()).not.toContain("Shorten");
    });
});
