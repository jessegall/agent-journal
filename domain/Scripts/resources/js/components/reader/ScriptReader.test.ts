// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";

const posts: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (url: string) => posts.push(url), get: () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ScriptReader } = await import("./ScriptReader.vue");

const source = 'ON PromptSubmitted\n  YIELD "Read the diff."\nEND';
const flow = {
    trigger: "PromptSubmitted",
    line: 1,
    endLine: 3,
    steps: [{ keyword: "YIELD", text: '"Read the diff."', line: 2, yes: [], no: [] }],
};

function editor(problems: { line: number; message: string }[] = []) {
    return mount(ScriptReader, {
        attachTo: document.body,
        props: {
            reader: { title: "Review", fields: [], sections: [], primaryActions: [], secondaryActions: [], forms: [] },
            vocabulary: { keywords: ["ON", "YIELD", "END"], hooks: ["PromptSubmitted"] },
            script: { id: "s1", actorId: "a1", name: "Review", source, workingCopy: null },
            compilation: { problems, flows: problems.length === 0 ? [flow] : [] },
            revisionNumber: 4,
        },
    });
}

afterEach(() => {
    posts.length = 0;
    document.body.innerHTML = "";
});

it("edits the working copy, shows the check and its flow, and saves the next revision", async () => {
    const view = editor();

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("PromptSubmitted");
    expect(view.get("[data-script-status]").text()).toContain("Revision 4 saved");
    expect(view.find("[data-script-no-problems]").exists()).toBe(true);
    expect(view.find('[data-script-flow-step="2"]').exists()).toBe(true);

    await view.get("[data-script-save]").trigger("click");

    expect(posts.at(-1)).toContain("/scripts/s1/revisions");
    view.unmount();
});

it("lists the check's problems and keeps the next revision from being saved", async () => {
    const view = editor([{ line: 1, message: "Unknown trigger Nowhere." }]);

    expect(view.get("[data-script-problems]").text()).toContain("Line 1: Unknown trigger Nowhere.");
    expect(view.get("[data-script-problem-count]").text()).toBe("1 problem");

    await view.get("[data-script-save]").trigger("click");

    expect(posts).toEqual([]);
    view.unmount();
});
