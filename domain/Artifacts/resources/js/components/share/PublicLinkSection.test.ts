// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shallowRef } from "vue";

const post = vi.fn();
const ask = vi.fn(async (href: string) => ({ link: `https://journal.example/view#${href.length}` }));
const visit = vi.fn();
const reload = vi.fn();
const create = vi.fn(async () => "https://journal.example/view#secret");
const listened: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { visit, post: vi.fn(), on: () => () => undefined },
    useForm: (data: Record<string, string> = {}) => {
        const form = {
            ...data,
            errors: {},
            processing: false,
            post: (href: string, options: unknown) => post(href, options, form),
        };

        return form;
    },
    useHttp: () => ({ post: ask, cancel: vi.fn() }),
    usePage: () => ({ props: {} }),
}));
vi.mock("@shared/useDialog", () => ({
    useDialog: () => ({ opened: shallowRef({ reference: { recordId: "artifact:7" } }), close: vi.fn(), reload }),
}));
vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: (event: string) => listened.push(event) }));
vi.mock("@shared/useIssueLink", () => ({
    useIssueLink: () => ({
        status: shallowRef("idle"),
        refusal: shallowRef(""),
        link: shallowRef(null),
        password: shallowRef(null),
        create,
        retry: vi.fn(),
        forgetAfter: vi.fn(),
    }),
}));

const { default: PublicLinkSection } = await import("./PublicLinkSection.vue");

enableAutoUnmount(afterEach);

function sharing(values: Record<string, unknown> = {}) {
    return {
        address: "https://journal.example",
        link: null,
        generation: 0,
        limitResetsAt: null,
        isEndedByUpdate: false,
        isOff: false,
        canTurnOn: false,
        offReason: null,
        ...values,
    };
}

const ACTIONS = {
    version: 3,
    prepare: { href: "/artifacts/7/releases?version=3" },
    turnOn: { href: "/artifacts/7/links/turn-on" },
    issueHref: "/artifacts/7/links",
    showHref: "/artifacts/7/links/show",
    comments: { href: "/actions/SwitchVisitorCommentsCommand/7?isOpen=1" },
    plays: { href: "/actions/SwitchVisitorPlayCommand/7?plays=1" },
    previewHref: "/artifacts/7/releases/preview",
    endHref: "/artifacts/7/links/end",
};

function copy(state: string) {
    return {
        id: "release-1",
        version: 3,
        origin: "https://journal.example",
        isMine: true,
        state,
        fault: state === "failed" ? "Not enough storage" : null,
        manifest: state === "ready" ? "manifest-1" : null,
        discard: { href: "/artifacts/7/releases?version=3&replaces=release-1" },
        isPreviewed: false,
    };
}

function content(values: Record<string, unknown> = {}) {
    return {
        address: "https://journal.example",
        tunnels: [],
        restriction: null,
        setUpHref: null,
        newest: 3,
        sharing: sharing(),
        actions: ACTIONS,
        copy: null,
        followed: [".artifacts.review"],
        drawn: 24,
        total: 60,
        inProgress: null,
        goesOut: "What goes out · 60 screens, 12 files",
        screenNames: ["Home"],
        fileNames: ["screens/home.html"],
        ...values,
    };
}

function mounted(values: Record<string, unknown> = {}) {
    return mount(PublicLinkSection, { props: { content: content(values) } as never });
}

describe("The public link of an artifact in Share", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        listened.length = 0;
    });

    afterEach(() => {
        Reflect.deleteProperty(navigator, "userAgentData");
        vi.restoreAllMocks();
    });

    it("prepares the copy and makes the link of it in one press", async () => {
        const section = mounted();

        await section.find("[data-link-create]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/artifacts/7/releases?version=3");
        expect(section.find("[data-release-preparing]").exists()).toBe(true);
        expect(create).not.toHaveBeenCalled();

        await section.setProps({ content: content({ copy: copy("ready") }) } as never);

        expect(create).toHaveBeenCalledWith(
            expect.objectContaining({ reviewed: { releaseId: "release-1" }, manifestHash: "manifest-1", lifetime: 7 }),
        );
    });

    it("makes the link of a copy that is ready at once", async () => {
        await mounted({ copy: copy("ready") })
            .find("[data-link-create]")
            .trigger("click");

        expect(post).not.toHaveBeenCalled();
        expect(create).toHaveBeenCalledOnce();
    });

    it("says why the copy failed and starts it again", async () => {
        const section = mounted({ copy: copy("failed") });

        expect(section.find("[data-release-fault]").text()).toBe("Not enough storage");

        await section.find("[data-link-create]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/artifacts/7/releases?version=3&replaces=release-1");
    });

    it("shows a copy that another opening of the dialog started", () => {
        const section = mounted({ copy: copy("preparing") });

        expect(section.find("[data-release-preparing]").exists()).toBe(true);
        expect(section.find("[data-link-create]").exists()).toBe(false);
    });

    it("offers the last finished version beside sharing anyway while a screen is worked on", async () => {
        const inProgress = {
            line: "In progress: Home",
            finishedVersion: 2,
            shareFinished: { label: "Share version 2", href: "/artifacts/7/releases?version=2" },
        };
        const section = mounted({ inProgress });

        expect(section.find("[data-share-in-progress]").text()).toBe("In progress: Home");
        expect(section.find("[data-link-create]").exists()).toBe(false);

        await section.find("[data-share-finished]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/artifacts/7/releases?version=2");
    });

    it("shares the version with its marked screen only when asked to anyway", async () => {
        const section = mounted({
            inProgress: { line: "In progress: Home", finishedVersion: null, shareFinished: null },
        });

        expect(section.find("[data-share-finished]").exists()).toBe(false);

        await section.find("[data-share-anyway]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/artifacts/7/releases?version=3");
    });

    it("turns links on before anything is made", async () => {
        const section = mounted({ sharing: sharing({ isOff: true, canTurnOn: true }) });

        expect(section.find("[data-link-create]").exists()).toBe(false);

        await section.find("[data-links-turn-on]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/artifacts/7/links/turn-on");
    });

    it("says what a tunnel service can read before one is set up", () => {
        const section = mounted({ address: null, setUpHref: "/settings/tunnels", sharing: sharing({ address: null }) });

        expect(section.find("[data-share-provider]").exists()).toBe(true);
        expect(section.find("[data-link-create]").exists()).toBe(false);
        expect(mounted().find("[data-share-provider]").exists()).toBe(false);
    });

    it("says how much goes out, and how far the screens are while it prepares", () => {
        const section = mounted({ copy: copy("preparing") });

        expect(section.find("[data-share-goes-out]").text()).toContain("60 screens, 12 files");
        expect(section.find("[data-share-screens]").text()).toBe("Home");
        expect(section.find("[data-share-files]").text()).toBe("screens/home.html");
        expect(section.find("[data-process-progress-bar]").attributes("style")).toContain("40%");
    });

    it("asks for a password with the link once that is turned on, on a secure page only", async () => {
        window.isSecureContext = true;
        const section = mounted({ copy: copy("ready") });

        await section.find("[data-link-password]").trigger("click");
        await section.find("[data-link-create]").trigger("click");

        expect(create).toHaveBeenCalledWith(expect.objectContaining({ withPassword: true }));

        window.isSecureContext = false;
        const plain = mounted();

        expect(plain.find("[data-link-password]").attributes("disabled")).toBeDefined();
        expect(plain.find("[data-link-password-https]").exists()).toBe(true);
    });

    it("shows the open link again, or says to replace one whose secret was not kept", () => {
        const kept = mounted({ sharing: sharing({ link: { version: 3, canBeShown: true, takesComments: false } }) });

        expect(ask).toHaveBeenCalledWith("/artifacts/7/links/show");
        expect(kept.find("[data-link-replace-to-see]").exists()).toBe(false);

        const old = mounted({ sharing: sharing({ link: { version: 3, canBeShown: false, takesComments: false } }) });

        expect(old.find("[data-link-replace-to-see]").exists()).toBe(true);
    });

    it("turns comments of visitors on from the open link", async () => {
        const section = mounted({
            sharing: sharing({ link: { version: 3, canBeShown: false, takesComments: false } }),
        });

        await section.find("[data-link-comments]").trigger("click");

        expect(post.mock.calls[0][0]).toBe(ACTIONS.comments.href);
    });

    it("asks for a version first", () => {
        const section = mounted({ newest: 0, sharing: null, actions: null });

        expect(section.find("[data-link-create]").exists()).toBe(false);
        expect(section.find("[data-share-publish-first]").exists()).toBe(true);
    });

    it("reads itself again at its events, on return and on reconnect, until it is gone", () => {
        const section = mounted();

        window.dispatchEvent(new Event("focus"));
        window.dispatchEvent(new Event("online"));
        section.unmount();
        window.dispatchEvent(new Event("focus"));

        expect(listened).toEqual([".artifacts.review"]);
        expect(reload.mock.calls.length).toBe(2);
        expect(reload).toHaveBeenCalledWith({ only: ["section"] });
    });

    it("asks for a preview of the copy before a link lets visitors play", async () => {
        const tab = { opener: window, location: { replace: vi.fn() }, close: vi.fn() };
        vi.spyOn(window, "open").mockReturnValue(tab as never);
        Object.defineProperty(navigator, "userAgentData", {
            configurable: true,
            get: () => ({ brands: [{ brand: "Chromium", version: "158" }] }),
        });
        window.isSecureContext = true;
        const section = mounted({ canPlay: true });

        await section.find("[data-link-plays]").trigger("click");

        expect(section.find("[data-link-create]").attributes("disabled")).toBeDefined();
        expect(section.find("[data-share-goes-out]").text()).toContain("Includes the design’s code");

        await section.find("[data-link-preview]").trigger("click");

        expect(tab.opener).toBeNull();
        expect(post.mock.calls[0][0]).toBe("/artifacts/7/releases?version=3");

        await section.setProps({ content: content({ canPlay: true, copy: copy("ready") }) } as never);
        await vi.waitFor(() => expect(post).toHaveBeenCalledTimes(2));

        const [href, options, sent] = post.mock.calls[1];

        expect(href).toBe("/artifacts/7/releases/preview");
        expect(sent.releaseId).toBe("release-1");
        expect(sent.previewDigest).toMatch(/^[0-9a-f]{64}$/);

        options.onSuccess();

        expect(tab.location.replace.mock.calls[0][0]).toMatch(
            /^https:\/\/journal\.example\/view#preview\.[A-Za-z0-9_-]{43}$/,
        );
        expect(create).not.toHaveBeenCalled();

        await section.setProps({
            content: content({ canPlay: true, copy: { ...copy("ready"), isPreviewed: true } }),
        } as never);

        expect(section.find("[data-link-previewed]").exists()).toBe(true);

        await section.find("[data-link-create]").trigger("click");

        expect(create).toHaveBeenCalledWith(expect.objectContaining({ plays: true }));
    });

    it("has no preview in another browser than Chrome or Edge", () => {
        const section = mounted({ canPlay: true });

        expect(section.find("[data-link-preview-browser]").exists()).toBe(true);
        expect(section.find("[data-link-preview]").exists()).toBe(false);
    });

    it("switches Play of a link whose copy was previewed, and of no other", async () => {
        const link = { version: 3, canBeShown: true, takesComments: false, canPlay: true, plays: false };
        const unseen = mounted({ sharing: sharing({ link: { ...link, isPreviewed: false } }) });

        expect(unseen.find("[data-link-plays]").attributes("disabled")).toBeDefined();

        const seen = mounted({ sharing: sharing({ link: { ...link, isPreviewed: true } }) });

        await seen.find("[data-link-plays]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/actions/SwitchVisitorPlayCommand/7?plays=1");
    });
});
