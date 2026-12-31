// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Answer = { link: string | null };

const answers: ((answer: Answer) => void)[] = [];
const post = vi.fn(() => new Promise<Answer>((resolve) => answers.push(resolve)));
const cancel = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ useHttp: () => ({ post, cancel }) }));

const { default: ShownLink } = await import("./ShownLink.vue");

enableAutoUnmount(afterEach);

describe("The open link shown again", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        answers.length = 0;
    });

    it("asks its own address and shows the answer", async () => {
        const shown = mount(ShownLink, { props: { href: "/links/show", generation: 1 } });

        answers[0]({ link: "https://journal.example/view#one" });
        await flushPromises();

        expect(post).toHaveBeenCalledWith("/links/show");
        expect(shown.find<HTMLInputElement>("[data-copy-field-text]").element.value).toBe(
            "https://journal.example/view#one",
        );
    });

    it("says to replace the link once its secret is gone", async () => {
        const shown = mount(ShownLink, { props: { href: "/links/show", generation: 1 } });

        expect(shown.find("[data-link-replace-to-see]").exists()).toBe(false);

        answers[0]({ link: null });
        await flushPromises();

        expect(shown.find("[data-shown-link]").exists()).toBe(false);
        expect(shown.find("[data-link-replace-to-see]").exists()).toBe(true);
    });

    it("drops an answer that comes for a link that was replaced", async () => {
        const shown = mount(ShownLink, { props: { href: "/links/show", generation: 1 } });

        await shown.setProps({ generation: 2 });
        answers[0]({ link: "https://journal.example/view#old" });
        await flushPromises();

        expect(cancel).toHaveBeenCalled();
        expect(shown.find("[data-shown-link]").exists()).toBe(false);
    });
});
