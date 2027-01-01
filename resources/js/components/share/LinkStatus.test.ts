// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";

type Options = {
    onSuccess: (page: { flash: Record<string, unknown> }) => void;
    onHttpException: (response: { status: number }) => boolean;
    onNetworkError: () => boolean;
    onFinish: () => void;
};

const post = vi.fn<(href: string, data: Record<string, unknown>, options: Options) => void>();
type Visit = { method: string; url: URL; prefetch: boolean };

let leaving: (event: { detail: { visit: Visit } }) => unknown = () => undefined;
const on = vi.fn((_type: string, listener: typeof leaving) => {
    leaving = listener;

    return () => (leaving = () => undefined);
});

vi.mock("@inertiajs/vue3", () => ({ router: { post, on } }));

const { default: LinkStatus } = await import("./LinkStatus.vue");

const link = {
    version: 2,
    origin: "https://journal.example",
    endsAt: "2027-01-06T14:02:00+00:00",
    sharedBy: "Robin",
    isTemporary: true,
    isPaused: true,
    asksPassword: false,
    canBeShown: false,
    takesComments: false,
};

function sharing(values: Record<string, unknown> = {}) {
    return { link, generation: 3, limitResetsAt: null, isEndedByUpdate: false, ...values };
}

function mounted() {
    return mount(LinkStatus, { props: { sharing: sharing(), endHref: "/end", answer: "artifactLinkEnd" } as never });
}

/** Answers the next post as a lost connection, an HTTP refusal or the journal's answer. */
function answers(answer: "lost" | number | { isEnded: boolean }): void {
    post.mockImplementationOnce((_href, _data, options) => {
        if (answer === "lost") options.onNetworkError();
        else if (typeof answer === "number") options.onHttpException({ status: answer });
        else options.onSuccess({ flash: { artifactLinkEnd: answer } });

        options.onFinish();
    });
}

describe("The link an artifact has", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.useFakeTimers();
    });

    afterEach(() => vi.useRealTimers());

    it("shows its version, address, end and that it may change and stands still", () => {
        const status = mounted();

        expect(status.text()).toContain("2");
        expect(status.find("[data-link-origin]").text()).toBe("https://journal.example");
        expect(status.find("[data-link-ends]").text()).toContain("GMT");
        expect(status.find("[data-link-shared-by]").text()).toContain("Robin");
        expect(status.find("[data-link-temporary]").exists()).toBe(true);
        expect(status.find("[data-link-paused]").exists()).toBe(true);
    });

    it("sends the same end again until it is confirmed, also through an update", async () => {
        const status = mounted();

        answers("lost");
        answers(503);
        answers({ isEnded: true });

        await status.find("[data-link-end]").trigger("click");

        expect(status.find("[data-link-unconfirmed]").exists()).toBe(true);
        expect(status.find("[data-link-ended]").exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(1_000);
        await vi.advanceTimersByTimeAsync(2_000);
        await status.setProps({ sharing: sharing({ link: null, generation: 4 }) } as never);

        expect(post.mock.calls.map(([, data]) => data)).toEqual([
            { generation: 3 },
            { generation: 3 },
            { generation: 3 },
        ]);
        expect(status.find("[data-link-ended]").exists()).toBe(true);
    });

    it("tries at once on reconnect", async () => {
        const status = mounted();

        answers("lost");
        answers({ isEnded: true });
        await status.find("[data-link-end]").trigger("click");
        window.dispatchEvent(new Event("online"));

        expect(post).toHaveBeenCalledTimes(2);
    });

    it("stops and says so once the sharing changed meanwhile", async () => {
        const status = mounted();

        answers("lost");
        await status.find("[data-link-end]").trigger("click");
        await status.setProps({ sharing: sharing({ generation: 5 }) } as never);
        await vi.advanceTimersByTimeAsync(60_000);
        await nextTick();

        expect(post).toHaveBeenCalledTimes(1);
        expect(status.find("[data-link-changed]").exists()).toBe(true);
    });

    it("asks before the page is left while an end is not confirmed", async () => {
        const confirm = vi.fn(() => false);
        vi.stubGlobal("confirm", confirm);
        const status = mounted();
        const visit = { method: "get", url: new URL("https://journal.example/documents"), prefetch: false };

        expect(leaving({ detail: { visit } })).toBeUndefined();

        answers("lost");
        await status.find("[data-link-end]").trigger("click");

        expect(leaving({ detail: { visit } })).toBe(false);
        expect(confirm).toHaveBeenCalledTimes(1);

        status.unmount();

        expect(leaving({ detail: { visit } })).toBeUndefined();
    });

    it("says it was not ended once the person is signed out", async () => {
        const status = mounted();

        answers(419);
        await status.find("[data-link-end]").trigger("click");
        await vi.advanceTimersByTimeAsync(60_000);

        expect(post).toHaveBeenCalledTimes(1);
        expect(status.find("[data-link-ended]").exists()).toBe(false);
        expect(status.find("[data-link-not-ended]").exists()).toBe(true);
    });
});
