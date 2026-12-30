// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { translate } from "@shared/translate";

type SentOptions = { only: string[]; async: boolean; onFinish: () => void };

const sent: { href: string; options: SentOptions }[] = [];
const sentOnLeaving: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { template: "<a><slot /></a>" },
    router: { post: (href: string, _data: unknown, options: SentOptions) => sent.push({ href, options }) },
    useHttp: () => ({ post: (href: string) => sentOnLeaving.push(href) }),
}));

const { default: FavoriteButton } = await import("./FavoriteButton.vue");

const PAUSE = 400;

function star(isFavorite: boolean): VueWrapper {
    return mount(FavoriteButton, { props: { isFavorite, href: "/items/1/favorite", subject: "Talk" } });
}

function look(view: VueWrapper): string | undefined {
    return view.get("[data-favorite-button]").attributes("data-favorite-button");
}

async function press(view: VueWrapper): Promise<void> {
    await view.get("button").trigger("click");
}

describe("FavoriteButton", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        sent.length = 0;
        sentOnLeaving.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("names what a press does, with the item it is about", () => {
        const values = { subject: "Talk" };

        expect(star(false).get("button").attributes("aria-label")).toBe(
            translate("core.frontend.button.favorite_button.add_subject", values),
        );
        expect(star(true).get("button").attributes("aria-label")).toBe(
            translate("core.frontend.button.favorite_button.remove_subject", values),
        );
    });

    it("fills at once and says so, and sends the change after a moment", async () => {
        const view = star(false);

        await press(view);

        expect(look(view)).toBe("on");
        expect(view.get("[role='status']").text()).toBe(translate("core.frontend.button.favorite_button.added"));
        expect(sent).toHaveLength(0);

        vi.advanceTimersByTime(PAUSE);

        expect(sent).toHaveLength(1);
        expect(sent[0]).toMatchObject({ href: "/items/1/favorite", options: { only: ["results"], async: true } });

        await view.setProps({ isFavorite: true, href: "/items/1/unfavorite" });
        sent[0]!.options.onFinish();
        await flushPromises();

        expect(look(view)).toBe("on");
        expect(view.get("[role='status']").text()).toBe("");
    });

    it("sends nothing for a press that is taken back in that moment", async () => {
        const view = star(false);

        await press(view);
        await press(view);
        vi.runAllTimers();

        expect(look(view)).toBe("off");
        expect(sent).toHaveLength(0);
    });

    it("sends the change at once when the page is left", async () => {
        const view = star(false);

        await press(view);
        view.unmount();
        vi.runAllTimers();

        expect(sentOnLeaving).toEqual(["/items/1/favorite"]);
        expect(sent).toHaveLength(0);
    });

    it("sends a press made while the one before was on its way after it", async () => {
        const view = star(false);

        await press(view);
        vi.advanceTimersByTime(PAUSE);
        await press(view);
        vi.advanceTimersByTime(PAUSE);

        expect(sent).toHaveLength(1);

        await view.setProps({ isFavorite: true, href: "/items/1/unfavorite" });
        sent[0]!.options.onFinish();
        await flushPromises();

        expect(look(view)).toBe("off");
        expect(sent.map(({ href }) => href)).toEqual(["/items/1/favorite", "/items/1/unfavorite"]);
    });

    it("goes back when the change was refused", async () => {
        const view = star(false);

        await press(view);
        vi.advanceTimersByTime(PAUSE);
        sent[0]!.options.onFinish();
        await flushPromises();

        expect(look(view)).toBe("off");
    });
});
