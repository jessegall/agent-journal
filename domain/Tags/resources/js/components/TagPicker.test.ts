// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import type { TagChoiceData, TagLineData } from "@generated/types/tags";

interface Sent {
    href: string;
    data: object;
    options: { onError: (errors: Record<string, string>) => void; onFinish: () => void };
}

const page = reactive<{ props: { tagChoices?: TagChoiceData[] } }>({ props: {} });
const sent: Sent[] = [];
const reloads: { only?: string[] }[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => page,
    router: {
        on: () => () => undefined,
        reload: (options: { only?: string[] }) => reloads.push(options),
    },
    useForm: (data: object) => ({
        post: (href: string, options: Sent["options"]) => sent.push({ href, data, options }),
    }),
}));

const { default: TagPicker } = await import("./TagPicker.vue");

const part: TagLineData = {
    component: { owner: "Tags", path: "components/TagLine" },
    record: "task:one",
    tags: [{ id: "stock", name: "stock", href: "/tags/stock", removeHref: "/untag/stock" }],
    addHref: "/tag",
};

let view: VueWrapper;

beforeEach(async () => {
    sent.length = 0;
    reloads.length = 0;
    page.props = {
        tagChoices: [
            { id: "repairs", name: "repairs", count: 5 },
            { id: "stock", name: "stock", count: 3 },
        ],
    };
    view = mount(TagPicker, { props: { part }, attachTo: document.body });
    await view.get("[data-add-tag]").trigger("click");
    await nextTick();
});

afterEach(() => view.unmount());

function choices(): HTMLElement[] {
    return [...document.querySelectorAll<HTMLElement>("[data-tag-choice]")];
}

async function type(words: string): Promise<HTMLInputElement> {
    const field = document.querySelector<HTMLInputElement>("[data-tag-picker] input")!;

    field.value = words;
    field.dispatchEvent(new Event("input", { bubbles: true }));
    await nextTick();
    await nextTick();

    return field;
}

describe("the list of tags to put on a record", () => {
    it("reads the tags as it opens and shows those the record has first, ticked", () => {
        expect(reloads[0]?.only).toEqual(["tagChoices"]);
        expect(choices().map((choice) => choice.getAttribute("aria-selected"))).toEqual(["true", "false"]);
        expect(choices()[0]?.textContent).toContain("stock");
    });

    it("takes a ticked tag off and puts another on, and ticks it before the answer", async () => {
        choices()[0]?.click();
        choices()[1]?.click();
        await nextTick();

        expect(sent.map(({ href }) => href)).toEqual(["/untag/stock", "/tag"]);
        expect(sent[1]?.data).toEqual({ records: ["task:one"], names: ["repairs"], isNew: true });
        expect(choices().map((choice) => choice.getAttribute("aria-selected"))).toEqual(["false", "true"]);
    });

    it("takes the tick away again and says why when the tag is refused", async () => {
        choices()[1]?.click();
        sent[0]?.options.onError({ records: "A record has at most 10 tags." });
        sent[0]?.options.onFinish();
        await nextTick();

        expect(choices()[1]?.getAttribute("aria-selected")).toBe("false");
        expect(document.querySelector("[data-tag-refusal]")?.textContent).toBe("A record has at most 10 tags.");
    });

    it("shows a tag close to a new name, and Enter on the last line makes the new one", async () => {
        const field = await type("repair");

        expect(choices().map((choice) => choice.textContent)).toEqual([expect.stringContaining("repairs")]);

        for (const key of ["ArrowDown", "Enter"]) {
            field.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true }));
            await nextTick();
        }

        expect(sent[0]?.data).toEqual({ records: ["task:one"], names: ["repair"], isNew: true });
    });

    it("offers no second tag for another spelling of one that exists", async () => {
        await type("Re-Pairs");

        expect(choices()).toHaveLength(1);
        expect(document.querySelector("[data-create-tag]")).toBeNull();
    });
});
