// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";

const page = { url: "/chats/1" };

vi.mock("@inertiajs/vue3", () => ({ router: { on: vi.fn(), visit: vi.fn() }, usePage: () => page }));

const { OverlayMiddleware } = await import("./overlayVisits");
const { overlayAddress, OVERLAY_NAME, OWN_PAGE_HEADER } = await import("@shared/overlay");

const ARTIFACT = "/artifacts/01mb4bh350xyw7kdtzcyxjmps9";

function visit(href: string, options: object = {}) {
    const next = vi.fn();
    new OverlayMiddleware().visit({ href, options }, next);

    return next;
}

describe("A visit of a page that opens over the open page", () => {
    afterEach(() => {
        overlayAddress.value = null;
        page.url = "/chats/1";
        window.name = "";
        vi.restoreAllMocks();
    });

    it("goes into the frame, and the open page is not left", () => {
        expect(visit(ARTIFACT)).not.toHaveBeenCalled();
        expect(overlayAddress.value).toBe(ARTIFACT);
    });

    it.each([
        ["the list", "/artifacts", {}],
        ["another page", "/tasks/1", {}],
        ["a write", `${ARTIFACT}/play`, { method: "post" }],
        ["the page of its own", ARTIFACT, { headers: { [OWN_PAGE_HEADER]: "1" } }],
    ])("is left as it is for %s", (_what, href, options) => {
        expect(visit(href, options)).toHaveBeenCalled();
        expect(overlayAddress.value).toBeNull();
    });

    it("is left as it is on the page of an artifact itself", () => {
        page.url = ARTIFACT;

        expect(visit(`${ARTIFACT}/versions`)).toHaveBeenCalled();
        expect(overlayAddress.value).toBeNull();
    });

    it("replaces in the frame, and hands any other address to the page around it", () => {
        const said = vi.fn();
        vi.spyOn(window, "parent", "get").mockReturnValue({ postMessage: said } as unknown as Window);
        window.name = OVERLAY_NAME;
        page.url = ARTIFACT;

        const inside = visit(`${ARTIFACT}/versions`);
        expect(inside.mock.calls[0][0].options).toEqual({ replace: true });

        expect(visit("/chats/1")).not.toHaveBeenCalled();
        expect(said).toHaveBeenCalledWith(
            { overlay: "go", href: "/chats/1", isOwnPage: false },
            window.location.origin,
        );
    });
});
