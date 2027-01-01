// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();
const visit = vi.fn();

function useForm(initial: Record<string, unknown>) {
    const form: Record<string, unknown> = {
        ...initial,
        post(href: string, options: unknown) {
            post(href, Object.fromEntries(Object.keys(initial).map((key) => [key, form[key]])), options);
        },
    };

    return form;
}

vi.mock("@inertiajs/vue3", () => ({ router: { visit }, useForm, usePage: () => ({ props: {} }) }));

const { default: PlayButton } = await import("./PlayButton.vue");

const play = {
    askHref: "/artifacts/1/play",
    doorAddress: "http://127.0.0.1:54710/play",
    screens: [],
    followHref: "/artifacts/1/play/follow",
};

function mounted() {
    return mount(PlayButton, {
        attachTo: document.body,
        props: { play, version: 3, position: 1 } as never,
        global: {
            stubs: {
                AlertDialog: { props: ["open"], template: "<div v-if='open'><slot name='footer' /></div>" },
                PlayScreen: {
                    props: ["door", "ticket"],
                    template: "<div data-screen-of>{{ door }} {{ ticket }}</div>",
                },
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

async function openedWithLinks() {
    const answers: (() => void)[] = [];
    const screens = [{ name: "home", href: "/artifacts/2/versions/1?screen=1" }];
    const other = { ...play, askHref: "/artifacts/2/play", screens };
    post.mockImplementation((href, _data, options) => {
        const flash = { play: { ticket: href, line: null }, follow: { play: other, version: 7 } };
        answers.push(() => options.onSuccess({ flash }));
    });
    const shown = mount(PlayButton, {
        attachTo: document.body,
        props: { play, version: 3, position: 1 } as never,
        global: {
            stubs: {
                AlertDialog: { props: ["open"], template: "<div v-if='open'><slot name='footer' /></div>" },
                PlayScreen: {
                    props: ["ticket", "start"],
                    emits: ["follow", "closing", "close"],
                    template: `<div>
                        <span data-ticket>{{ ticket }} {{ start }}</span>
                        <button data-follow @click="$emit('follow', 'other/words', 'home')" />
                        <button data-closing @click="$emit('closing')" />
                        <button data-close @click="$emit('close')" />
                    </div>`,
                },
            },
        },
    });
    await pressAndAccept(shown);
    answers.shift()!();
    await flushPromises();

    return Object.assign(shown, { answers });
}

describe("The Play button", () => {
    afterEach(() => {
        post.mockReset();
        visit.mockReset();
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
        answers({ ticket: null, line: null });

        const refused = mounted();
        await pressAndAccept(refused);

        expect(refused.emitted("still")).toHaveLength(1);
        expect(refused.find("[data-screen-of]").exists()).toBe(false);
        refused.unmount();
    });

    it("can be pressed from another button", async () => {
        const shown = mounted();
        (shown.vm as unknown as { press: () => void }).press();
        await flushPromises();

        expect(shown.find("[data-play-start]").exists()).toBe(true);
        shown.unmount();
    });

    it("asks for one page when Play gives the screen it ended on", async () => {
        answers({ ticket: "abc", line: null });
        const screens = [
            { name: "home", href: "/artifacts/1/versions/3?screen=1" },
            { name: "done", href: "/artifacts/1/versions/3?screen=2" },
        ];
        const shown = mount(PlayButton, {
            attachTo: document.body,
            props: { play: { ...play, screens }, version: 3, position: 1 } as never,
            global: {
                stubs: {
                    AlertDialog: { props: ["open"], template: "<div v-if='open'><slot name='footer' /></div>" },
                    PlayScreen: {
                        emits: ["screen"],
                        template: "<button data-ended @click=\"$emit('screen', 'done')\" />",
                    },
                },
            },
        });
        await pressAndAccept(shown);
        await shown.get("[data-ended]").trigger("click");

        expect(visit).toHaveBeenCalledTimes(1);
        shown.unmount();
    });

    it("plays the artifact a link leads to, and says when there is none to see", async () => {
        const other = { ...play, askHref: "/artifacts/2/play" };
        post.mockImplementation((href, data, options) => {
            const follow = data.target === "gone" ? { play: null, version: 0 } : { play: other, version: 7 };

            options.onSuccess({ flash: { play: { ticket: href, line: null }, follow } });
        });
        const shown = mount(PlayButton, {
            attachTo: document.body,
            props: { play, version: 3, position: 1 } as never,
            global: {
                stubs: {
                    AlertDialog: { props: ["open"], template: "<div v-if='open'><slot name='footer' /></div>" },
                    PlayScreen: {
                        props: ["ticket", "notice", "canReturn"],
                        emits: ["follow", "back"],
                        template: `<div>
                            <span data-ticket>{{ ticket }} {{ notice }} {{ canReturn }}</span>
                            <button data-follow @click="$emit('follow', 'other', 'home')" />
                            <button data-follow-gone @click="$emit('follow', 'gone', 'home')" />
                            <button data-return @click="$emit('back')" />
                        </div>`,
                    },
                },
            },
        });
        await pressAndAccept(shown);
        await shown.get("[data-follow]").trigger("click");

        expect(post).toHaveBeenCalledWith("/artifacts/2/play", { version: 7 }, expect.anything());
        expect(shown.get("[data-ticket]").text()).toContain("/artifacts/2/play");

        await shown.get("[data-return]").trigger("click");

        expect(shown.get("[data-ticket]").text()).toContain("/artifacts/1/play");

        post.mockClear();
        await shown.get("[data-follow-gone]").trigger("click");

        expect(post).toHaveBeenCalledTimes(1);
        shown.unmount();
    });

    it("plays the first screen when the other artifact does not have the one the link names", async () => {
        const shown = await openedWithLinks();
        await shown.get("[data-follow]").trigger("click");
        shown.answers.shift()!();
        shown.answers.shift()!();
        await flushPromises();

        expect(shown.get("[data-ticket]").text()).toBe("/artifacts/2/play home");
        shown.unmount();
    });

    it("drops an answer that comes after the design closed Play", async () => {
        const shown = await openedWithLinks();
        await shown.get("[data-follow]").trigger("click");
        await shown.get("[data-closing]").trigger("click");
        shown.answers.shift()!();

        expect(shown.answers).toHaveLength(0);

        await shown.get("[data-follow]").trigger("click");
        shown.answers.shift()!();
        await shown.get("[data-closing]").trigger("click");
        await shown.get("[data-close]").trigger("click");
        shown.answers.shift()!();
        await flushPromises();

        expect(shown.find("[data-ticket]").exists()).toBe(false);
        shown.unmount();
    });

    it("says it is getting ready while the playing file is made", async () => {
        answers({ ticket: null, line: "Getting ready" });

        const shown = mounted();
        await pressAndAccept(shown);

        expect(shown.get("[data-play]").attributes("disabled")).toBeDefined();
        expect(shown.find("[data-play-line]").exists()).toBe(false);
        expect(shown.emitted("still")).toBeUndefined();
        shown.unmount();
    });

    it("lets Escape cancel a pending press", async () => {
        answers({ ticket: null, line: "Preparing…" });
        const shown = mounted();
        await pressAndAccept(shown);

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await flushPromises();

        expect(shown.get("[data-play]").attributes("disabled")).toBeUndefined();
        shown.unmount();
    });

    it("asks for a ticket when the page receives an update", async () => {
        answers({ ticket: null, line: "Preparing…" });
        const shown = mounted();
        await pressAndAccept(shown);
        answers({ ticket: "ready", line: null });

        await shown.setProps({ finishedAt: "2027-01-01T10:00:00Z" } as never);
        await flushPromises();

        expect(shown.get("[data-screen-of]").text()).toContain("ready");
        shown.unmount();
    });

    it("does not ask again while the file is still being made", async () => {
        answers({ ticket: null, line: "Preparing…" });
        const shown = mounted();
        await shown.setProps({ finishedAt: null } as never);
        await pressAndAccept(shown);
        await shown.setProps({ finishedAt: null } as never);

        expect(post).toHaveBeenCalledTimes(1);
        shown.unmount();
    });

    it("does not miss an update that arrives before the first answer", async () => {
        const replies: ((page: unknown) => void)[] = [];
        post.mockImplementation((_href, _data, options) => replies.push(options.onSuccess));
        const shown = mounted();
        await pressAndAccept(shown);
        await shown.setProps({ finishedAt: "2027-01-01T10:00:00Z" } as never);
        replies.shift()!({ flash: { play: { ticket: null, line: "Preparing…" } } });
        replies.shift()!({ flash: { play: { ticket: "ready", line: null } } });
        await flushPromises();

        expect(shown.get("[data-screen-of]").text()).toContain("ready");
        shown.unmount();
    });

    it("drops a pending press when the page moves to another screen", async () => {
        answers({ ticket: null, line: "Preparing…" });
        const shown = mounted();
        await pressAndAccept(shown);
        await shown.setProps({ position: 2 } as never);
        await shown.setProps({ finishedAt: "2027-01-01T10:00:00Z" } as never);

        expect(post).toHaveBeenCalledTimes(1);
        expect(shown.get("[data-play]").attributes("disabled")).toBeUndefined();
        shown.unmount();
    });

    it("shows the still picture when preparation gives up", async () => {
        answers({ ticket: null, line: "Preparing…" });
        const shown = mounted();
        await pressAndAccept(shown);
        answers({ ticket: null, line: null });
        await shown.setProps({ finishedAt: "2027-01-01T10:00:00Z" } as never);
        await flushPromises();

        expect(shown.emitted("still")).toHaveLength(1);
        expect(shown.get("[data-play]").attributes("disabled")).toBeUndefined();
        shown.unmount();
    });
});
