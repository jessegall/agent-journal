// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { CodeAnswerData } from "@generated/types/code";
import type { ProjectFileData, ProjectReadRefusal } from "@generated/types/projects";
import { translate } from "@shared/translate";

const post = vi.fn();
const say = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload: vi.fn() },
    usePage: () => ({ props: {} }),
    useForm: () => ({
        errors: {},
        processing: false,
        transform: (send: () => object) => ({ post: (href: string) => post(href, send()) }),
    }),
}));

const { default: OpenFile } = await import("./OpenFile.vue");

const CodeLines = { name: "CodeLines", props: ["code", "isWhole"], template: "<pre>{{ code }}</pre>" };

function shown(answer?: { file?: ProjectFileData; refusal?: ProjectReadRefusal }) {
    const whole = answer && { type: "file", path: "web/a.ts", folder: null, file: null, refusal: null, ...answer };

    return mount(OpenFile, {
        props: {
            path: "web/a.ts",
            answer: whole as CodeAnswerData | undefined,
            address: "/projects/1/code",
            quoteSource: "project=1",
            focusLine: null,
            offers: [],
            comments: [],
            chat: null,
            sendHref: "/actions/comment",
            withChat: () => undefined,
            say: () => undefined,
        },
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
    ["too_large", "Too large", false],
    ["missing", "File not found", true],
    ["binary", translate("code.frontend.file.binary"), true],
    ["not_connected", "Not connected", true],
    ["preparing", "Preparing…", false],
    ["program_unavailable", "Couldn’t load", true],
    ["service_unreachable", "Couldn’t load", true],
    ["link", translate("code.frontend.file.link"), false],
] as [ProjectReadRefusal, string, boolean][])("says why a file does not show: %s", async (refusal, words, canRetry) => {
    const view = shown({ refusal });

    expect(view.get("[data-empty-state-title]").text()).toBe(words);
    expect(view.find("pre").exists()).toBe(false);
    expect(view.find("button").exists()).toBe(canRetry);
});

it("keeps the reason under Details for a service that is down", async () => {
    const view = shown({ refusal: "service_unreachable" });

    expect(view.find("[data-refusal-details]").exists()).toBe(false);
    await view.get("[data-folded-section]").trigger("click");

    expect(view.get("[data-refusal-details]").text()).toBe(
        translate("code.frontend.files.service_unreachable_details"),
    );
});

const CHOSEN = { range: document.createRange(), frame: document.body, firstLine: 2, lastLine: 2, text: "tw" };

function choosing(props: object) {
    const letGo = vi.fn();
    const chooser = {
        name: "CodeLines",
        setup: () => ({ chosen: { ...CHOSEN, letGo } }),
        template: '<div><slot name="chosen" v-bind="chosen" /></div>',
    };
    const file = { type: "text", version: "v", text: "one\ntwo\nthree", media: null, content: null };
    const answer = { type: "file", path: "web/a.ts", folder: null, refusal: null, file };
    const view = mount(OpenFile, {
        attachTo: document.body,
        props: {
            path: "web/a.ts",
            answer: answer as unknown as CodeAnswerData,
            address: "/projects/1/code",
            quoteSource: "project=1",
            focusLine: null,
            offers: [],
            comments: [],
            chat: null,
            sendHref: "/actions/comment",
            withChat: () => undefined,
            say,
            ...props,
        },
        global: { stubs: { CodeLines: chooser, ChosenWordsOffer: { template: "<div><slot /></div>" } } },
    });

    return { view, letGo };
}

it.each([
    ["[data-code-quote]", false],
    ["[data-code-ask]", true],
])("puts the chosen lines in the box of the chat, and asks for the cursor only at Ask: %s", async (button, asks) => {
    const { view, letGo } = choosing({});

    await view.get(button).trigger("click");

    expect(say).toHaveBeenCalledExactlyOnceWith(expect.stringContaining("two"), asks);
    expect(view.find("textarea").exists()).toBe(false);
    expect(letGo).toHaveBeenCalled();
    view.unmount();
});

it("sends what was typed about the lines once a chat was chosen, and nothing is pressed twice", async () => {
    let waiting: (() => void) | undefined;
    const { view } = choosing({ withChat: (work: () => void) => (waiting = work) });

    await view.get("[data-code-comment]").trigger("click");
    await view.get("textarea").setValue("Round this.");
    await view.get("form").trigger("submit");

    expect(post).not.toHaveBeenCalled();

    await view.setProps({ chat: { inboxId: "a", label: "Shop", agentName: "Nora Vale" } });
    waiting?.();
    await nextTick();

    expect(view.get("[data-comment-to]").text()).toContain("Nora Vale");
    expect(post).toHaveBeenCalledExactlyOnceWith("/actions/comment", {
        block: expect.stringContaining("```ts lines=2 project=1 file=web/a.ts\ntwo\n```"),
        path: "web/a.ts",
        firstLine: 2,
        code: "two",
        isQuestion: 0,
        quote: "two",
        quoteBefore: "one ",
        quoteAfter: " three",
        quoteStart: 4,
        inbox: "a",
        text: "Round this.",
    });
    view.unmount();
});
