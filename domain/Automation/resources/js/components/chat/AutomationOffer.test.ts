// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { AutomationOfferData } from "@generated/types/automation";

const post = vi.fn();
const read = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: { post },
    useHttp: () => {
        const request = { cancel: vi.fn(), transform: (values: () => unknown) => ({ post: () => read(values()) }) };

        return request;
    },
}));

const { default: AutomationOffer } = await import("./AutomationOffer.vue");
const { READ_PAUSE } = await import("../../composables/useAskedAutomation");

const offer = {
    place: "inbox:c1",
    createHref: "/drafts",
    openings: ["every", "when"],
    phraseLimit: 80,
    speakers: [{ value: "ada", label: "Ada" }],
} as unknown as AutomationOfferData;

beforeEach(() => {
    vi.useFakeTimers();
    post.mockClear();
    read.mockReset();
});

afterEach(() => vi.useRealTimers());

it("asks the server nothing about an ordinary message", async () => {
    const page = mount(AutomationOffer, { props: { offer, words: "", message: null } });

    await page.setProps({ words: "If it gets worrying, tell them later" });
    await vi.advanceTimersByTimeAsync(READ_PAUSE);

    expect(read).not.toHaveBeenCalled();
    expect(page.find("[data-make-automation]").exists()).toBe(false);
});

it("offers an automation once the server reads one in the sentence, and sends the sentence to make it", async () => {
    const words = "Every Friday at 16:00, tell me what we shipped";

    read.mockResolvedValue({ asksForAutomation: true });

    const page = mount(AutomationOffer, { props: { offer, words, message: null } });

    await vi.advanceTimersByTimeAsync(READ_PAUSE);

    expect(read).toHaveBeenCalledWith(expect.objectContaining({ place: "inbox:c1", sentence: words }));

    await page.get("[data-make-automation]").trigger("click");

    expect(post).toHaveBeenCalledWith("/drafts", expect.objectContaining({ place: "inbox:c1", sentence: words }), {
        preserveScroll: true,
        preserveState: true,
    });
});

it("offers nothing for chosen words that are too long to wait for", () => {
    const page = mount(AutomationOffer, { props: { offer, words: "a".repeat(81), message: { authorId: "ada" } } });

    expect(page.find("[data-automate-selection]").exists()).toBe(false);
});

it.each([
    ["ada", "ada"],
    ["someone who left", undefined],
])("waits for chosen words of %s", async (authorId, actorId) => {
    const page = mount(AutomationOffer, { props: { offer, words: "the files", message: { authorId } } });

    await page.get("[data-automate-selection]").trigger("click");

    expect(page.emitted("taken")).toHaveLength(1);
    expect(post.mock.calls[0][1].fields.trigger).toEqual({ type: "said", phrase: "the files", actorId });
});
