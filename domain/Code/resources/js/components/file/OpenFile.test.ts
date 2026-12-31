// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { CodeAnswerData } from "@generated/types/code";
import type { ProjectFileData, ProjectReadRefusal } from "@generated/types/projects";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => ({ props: {} }) }));

const { default: OpenFile } = await import("./OpenFile.vue");

const CodeLines = { name: "CodeLines", props: ["code", "isWhole"], template: "<pre>{{ code }}</pre>" };

function shown(answer?: { file?: ProjectFileData; refusal?: ProjectReadRefusal }) {
    const whole = answer && { type: "file", path: "web/a.ts", folder: null, file: null, refusal: null, ...answer };

    return mount(OpenFile, {
        props: { path: "web/a.ts", answer: whole as CodeAnswerData | undefined },
        global: { stubs: { CodeLines } },
    });
}

it("shows bars while the file is read, and then its code", () => {
    const file = { type: "text", version: "v", text: "const a = 1;", media: null, content: null } as ProjectFileData;

    expect(shown().find("[data-skeleton-lines]").exists()).toBe(true);
    expect(shown({ file }).get("pre").text()).toBe("const a = 1;");
});

it("shows a picture as the server typed it", () => {
    const file = { type: "picture", version: "v", text: null, media: "image/png", content: "AAAA" } as ProjectFileData;

    expect(shown({ file }).get("img").attributes("src")).toBe("data:image/png;base64,AAAA");
});

it.each([
    ["private", "Private", false],
    ["too_large", "Too large", true],
    ["missing", "File not found", true],
    ["binary", "No preview", true],
    ["not_connected", "Not connected", true],
    ["preparing", "Preparing…", false],
    ["link", "Link", false],
] as [ProjectReadRefusal, string, boolean][])("says why a file does not show: %s", async (refusal, words, canRetry) => {
    const view = shown({ refusal });

    expect(view.get("[data-empty-state-title]").text()).toBe(words);
    expect(view.find("pre").exists()).toBe(false);
    expect(view.find("button").exists()).toBe(canRetry);
});
