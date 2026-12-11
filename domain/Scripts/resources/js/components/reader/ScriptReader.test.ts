// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

const posts: string[] = [];

vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");

    return {
        useForm: (data: Record<string, string>) =>
            reactive({ ...data, errors: {}, processing: false, post: (url: string) => posts.push(url) }),
        router: { get: () => undefined },
        Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    };
});

const { default: ScriptReader } = await import("./ScriptReader.vue");

it("edits the script's source and saves it to the script", async () => {
    const source = 'ON PromptSubmitted\n  YIELD "Read the diff."\nEND';
    const view = mount(ScriptReader, {
        attachTo: document.body,
        props: {
            reader: { title: "Review", fields: [], sections: [], primaryActions: [], secondaryActions: [], forms: [] },
            vocabulary: { keywords: ["ON", "YIELD", "END"], hooks: ["PromptSubmitted"] },
            script: { id: "s1", actorId: "a1", name: "Review", source },
        },
    });

    expect(view.get("[data-script-editor] .cm-content").text()).toContain("PromptSubmitted");

    await view.get("[data-script-save]").trigger("click");

    expect(posts.at(-1)).toContain("/scripts/s1");
    view.unmount();
});
