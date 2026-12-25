import { describe, expect, it } from "vitest";
import { emptyTool, toolValues, withStep } from "./toolDraft";
import type { ToolEditorData } from "@generated/types/toolkits";

const editor: ToolEditorData = {
    steps: [{ key: "media-tools", name: "Media tools", programs: ["ffmpeg", "ffprobe"], source: "Imported" }],
    stepPrograms: { "media-tools": ["ffmpeg", "ffprobe"] },
    probe: "--version",
    saveHref: "/actions/tool",
    toolsHref: "/toolkits/tools",
    archive: { label: "New tool from an archive", dialog: { key: "toolkits.archive" } } as ToolEditorData["archive"],
};

const media = editor.steps[0];

describe("toolDraft", () => {
    it("takes its name and first command from the install step it is put on", () => {
        const draft = withStep(emptyTool(editor), media);

        expect(draft).toEqual({
            name: "ffmpeg",
            step: "media-tools",
            commands: [{ name: "ffmpeg", program: "ffmpeg" }],
            probe: "--version",
        });
    });

    it("posts its commands by name with the program each runs, and its check as separate arguments", () => {
        const draft = { ...withStep(emptyTool(editor), media), probe: "-hide_banner  -version" };

        expect(toolValues(draft)).toEqual({
            name: "ffmpeg",
            contents: [],
            tool: { step: "media-tools", commands: { ffmpeg: "ffmpeg" }, arguments: ["-hide_banner", "-version"] },
        });
    });
});
