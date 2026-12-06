import { describe, expect, it, vi } from "vitest";

type Options = Record<string, unknown> & {
    onStart: (visit: unknown) => void;
    onFinish: (visit: unknown) => void;
};

const visits: Array<{ url: string; options: Options }> = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        visit: (url: string, options: Options) => visits.push({ url, options }),
    },
}));

const { sendPageAction } = await import("@shared/pageActions");

describe("sendPageAction", () => {
    it("sends by the route method, reloads only the props named, keeps the scroll and the state, and passes its own start and finish on", () => {
        const pageStart = vi.fn();
        const pageFinish = vi.fn();

        sendPageAction(
            { url: "/settings/save", method: "post" },
            { owner: "Reviews" },
            { only: ["page"], onStart: pageStart, onFinish: pageFinish },
        );
        const { url, options } = visits[0];
        options.onStart({});
        options.onFinish({});

        expect(url).toBe("/settings/save");
        expect(options).toMatchObject({
            method: "post",
            data: { owner: "Reviews" },
            only: ["page"],
            preserveScroll: true,
            preserveState: true,
        });
        expect(pageStart).toHaveBeenCalledOnce();
        expect(pageFinish).toHaveBeenCalledOnce();
    });
});
