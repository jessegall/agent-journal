// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const choose = vi.fn();

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));
vi.mock("@inertiajs/vue3", () => ({ router: {}, usePage: () => ({ props: {} }) }));

const { default: ReviewSteps } = await import("./ReviewSteps.vue");
const { default: ShareLinksOff } = await import("./ShareLinksOff.vue");

const prepare = { label: "start" };
const discard = { label: "discard" };

function mounted(copy: Record<string, unknown> | null) {
    const review = { version: 2, link: null, prepare, copy };

    return mount(ReviewSteps, { props: { review, isSending: false } as never });
}

describe("The steps of a review", () => {
    beforeEach(() => vi.clearAllMocks());

    it("starts a review while none is open", async () => {
        await mounted(null).find("[data-release-start]").trigger("click");

        expect(choose).toHaveBeenCalledWith(prepare);
    });

    it("discards the copy that is being made, or that stands in the way", async () => {
        const own = mounted({ version: 2, isMine: true, state: "preparing", discard });
        const other = mounted({ version: 1, isMine: false, state: "ready", discard });

        await own.find("[data-release-discard]").trigger("click");
        await other.find("[data-release-discard]").trigger("click");

        expect(choose.mock.calls).toEqual([[discard], [discard]]);
        expect(other.find("[data-release-busy]").exists()).toBe(true);
    });

    it("turns links on with one press, and says why where it cannot", async () => {
        const turnOn = { label: "on" };
        const off = mount(ShareLinksOff, { props: { review: { turnOn, offReason: null } } as never });
        const refused = mount(ShareLinksOff, { props: { review: { turnOn: null, offReason: "Ask" } } as never });

        await off.find("[data-links-turn-on]").trigger("click");

        expect(choose).toHaveBeenCalledWith(turnOn, expect.any(Function));
        expect(refused.find("[data-links-turn-on]").exists()).toBe(false);
        expect(refused.find("[data-links-off]").text()).toBe("Ask");
    });
});
