// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { post }, usePage: () => ({ props: {} }) }));

const { default: PlayButton } = await import("./PlayButton.vue");

const play = { askHref: "/artifacts/1/play", doorAddress: "http://127.0.0.1:54710/play" };

function mounted(shown: object | null = play) {
    return mount(PlayButton, {
        attachTo: document.body,
        props: { play: shown, version: 3 } as never,
        global: {
            stubs: {
                AlertDialog: { props: ["open"], template: "<div v-if='open'><slot name='footer' /></div>" },
                PlayScreen: { props: ["door", "ticket"], template: "<div data-screen-of>{{ door }} {{ ticket }}</div>" },
            },
        },
    });
}

function answers(answer: { ticket: string | null; line: string | null }) {
    post.mockImplementation((_href, _data, options) => options.onSuccess({ flash: { play: answer } }));
}

async function pressAndAccept(shown: ReturnType<typeof mounted>) {
    await shown.get("[data-play]").trigger("click");
    await shown.get("[data-play-start]").trigger("click");
    await flushPromises();
}

describe("The Play button", () => {
    afterEach(() => {
        post.mockReset();
        localStorage.clear();
        document.body.innerHTML = "";
    });

    it("asks nothing before the warning of a version is accepted", async () => {
        const shown = mounted();
        await shown.get("[data-play]").trigger("click");
        expect(post).not.toHaveBeenCalled();

        await shown.get("[data-play-start]").trigger("click");
        expect(post).toHaveBeenCalledWith("/artifacts/1/play", { version: 3 }, expect.anything());
        shown.unmount();
    });

    it("plays what it got a ticket for, without asking for the still picture", async () => {
        answers({ ticket: "abc", line: null });

        const shown = mounted();
        await pressAndAccept(shown);

        expect(shown.get("[data-screen-of]").text()).toBe(`${play.doorAddress} abc`);
        expect(shown.emitted("still")).toBeUndefined();
        shown.unmount();
    });

    it("asks for the still picture, and says nothing, where it cannot be played", async () => {
        const without = mounted(null);
        await without.get("[data-play]").trigger("click");

        expect(without.emitted("still")).toHaveLength(1);
        expect(without.text()).toBe("");
        expect(post).not.toHaveBeenCalled();
        without.unmount();

        answers({ ticket: null, line: null });
        const refused = mounted();
        await pressAndAccept(refused);

        expect(refused.emitted("still")).toHaveLength(1);
        expect(refused.find("[data-screen-of]").exists()).toBe(false);
        refused.unmount();
    });

    it("says it is getting ready while the playing file is made", async () => {
        answers({ ticket: null, line: "Getting ready" });

        const shown = mounted();
        await pressAndAccept(shown);

        expect(shown.get("[data-play-line]").text()).toBe("Getting ready");
        expect(shown.emitted("still")).toBeUndefined();
        shown.unmount();
    });
});
