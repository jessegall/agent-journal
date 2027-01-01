// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import { provideRoomyStep } from "@shared/roomyStep";

const post = vi.fn(() => Promise.resolve({ html: "<p>Page</p>", text: "Page", omissions: [] }));

type UpdateCallbacks = {
    onError: (errors: Record<string, string>) => void;
    onNetworkError: () => false;
    onFinish: () => void;
};

const visit = vi.fn<(href: string, data: Record<string, unknown>, options: UpdateCallbacks) => void>();
const create = vi.fn(() => Promise.resolve("https://journal.example/view#key"));
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useHttp: () => ({ post, cancel: vi.fn(), transform: vi.fn(), processing: false }),
    router: { post: visit, on: vi.fn(() => () => undefined) },
}));
vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ close: vi.fn(), reload }) }));
vi.mock("@shared/useIssueLink", () => ({
    useIssueLink: () => ({
        status: ref("idle"),
        refusal: ref(""),
        link: ref(null),
        password: ref(null),
        create,
        retry: vi.fn(),
        forgetAfter: vi.fn(),
    }),
}));

const { default: PublicPageSection } = await import("./PublicPageSection.vue");

enableAutoUnmount(afterEach);

const content = {
    type: "document",
    id: "01kaaaaaaaaaaaaaaaaaaaaaaa",
    awaitsPublishing: false,
    isOff: false,
    previewHref: "/share/preview",
    addressNote: null,
    address: { address: "https://journal.example", tunnels: [], restriction: null, setUpHref: null },
    generation: 0,
    link: null,
    issueHref: "/share/issue",
    showHref: "/share/show",
    updateHref: "/share/update",
    endHref: "/share/end",
};

async function previewed(): Promise<ReturnType<typeof mount>> {
    post.mockResolvedValueOnce({
        copyId: "copy-9",
        manifest: "manifest-9",
        origin: "https://journal.example",
        html: "<p>Page</p>",
        text: "Page",
        omissions: [],
    } as never);
    const link = {
        origin: "https://journal.example",
        endsAt: null,
        asksPassword: true,
        canBeShown: false,
        isBehind: true,
    };
    const shown = mount(PublicPageSection, { props: { content: { ...content, generation: 7, link } } as never });

    await shown.find("[data-preview]").trigger("click");
    await flushPromises();

    return shown;
}

describe("The public link of a page of its own", () => {
    beforeEach(() => vi.clearAllMocks());

    it("asks for room once there is a preview and then offers to refresh it", async () => {
        const isRoomy = ref(false);
        const dialog = defineComponent({
            setup() {
                provideRoomyStep(isRoomy);

                return () => h(PublicPageSection, { content });
            },
        });
        const shown = mount(dialog);

        expect(isRoomy.value).toBe(false);
        expect(shown.find("[data-preview]").exists()).toBe(true);

        await shown.find("[data-preview]").trigger("click");
        await flushPromises();

        expect(isRoomy.value).toBe(true);
        expect(shown.find("[data-preview]").exists()).toBe(false);
        expect(shown.find("[data-preview-refresh]").exists()).toBe(true);
    });

    it("creates a link to the page that was previewed, for the time chosen", async () => {
        post.mockResolvedValueOnce({
            copyId: "copy-1",
            manifest: "manifest-1",
            origin: "https://journal.example",
            html: "<p>Page</p>",
            text: "Page",
            omissions: [],
        } as never);
        const shown = mount(PublicPageSection, { props: { content } as never });

        await shown.find("[data-preview]").trigger("click");
        await flushPromises();
        await shown.find("[data-link-create]").trigger("click");
        await flushPromises();

        expect(create).toHaveBeenCalledWith(
            expect.objectContaining({
                reviewed: { type: "document", id: content.id, copyId: "copy-1" },
                manifestHash: "manifest-1",
                generation: 0,
                lifetime: 7,
                withPassword: false,
            }),
        );
        expect(reload).toHaveBeenCalled();
    });

    it("updates the link it has with the previewed page, and offers no update before a preview", async () => {
        post.mockResolvedValueOnce({
            copyId: "copy-2",
            manifest: "manifest-2",
            origin: "https://journal.example",
            html: "<p>Page</p>",
            text: "Page",
            omissions: [],
        } as never);
        const link = {
            origin: "https://journal.example",
            endsAt: null,
            asksPassword: false,
            canBeShown: false,
            isBehind: true,
        };
        const shown = mount(PublicPageSection, { props: { content: { ...content, generation: 3, link } } as never });

        expect(shown.find("[data-link-behind]").exists()).toBe(true);
        expect(shown.find("[data-share-address]").exists()).toBe(false);
        expect(shown.find("[data-link-update]").exists()).toBe(false);

        await shown.find("[data-preview]").trigger("click");
        await flushPromises();
        await shown.find("[data-link-update]").trigger("click");

        expect(visit).toHaveBeenCalledWith(
            "/share/update",
            expect.objectContaining({ copyId: "copy-2", manifestHash: "manifest-2", generation: 3 }),
            expect.anything(),
        );
    });

    it("sends nothing to the link when a previewed edit is left without approving it", async () => {
        const shown = await previewed();

        shown.unmount();

        expect(visit).not.toHaveBeenCalled();
    });

    it("says why an update was refused and reads the link again", async () => {
        const shown = await previewed();

        await shown.find("[data-link-update]").trigger("click");
        visit.mock.calls[0][2].onError({ link: "Changed while preparing. Preview again." });
        await flushPromises();

        expect(shown.find("[data-preview-problem]").text()).toBe("Changed while preparing. Preview again.");
        expect(reload).toHaveBeenCalled();
    });

    it("tries a lost update again as the same press", async () => {
        const shown = await previewed();

        await shown.find("[data-link-update]").trigger("click");
        visit.mock.calls[0][2].onNetworkError();
        visit.mock.calls[0][2].onFinish();
        await flushPromises();
        await shown.find("[data-link-update-retry]").trigger("click");

        expect(visit).toHaveBeenCalledTimes(2);
        expect(visit.mock.calls[1][1]).toEqual(visit.mock.calls[0][1]);
    });

    it("shows no choices beside Update, and replaces with them only after Replace link", async () => {
        const shown = await previewed();

        expect(shown.findComponent({ name: "LinkOptions" }).exists()).toBe(false);

        await shown.find("[data-link-replace]").trigger("click");

        expect(create).not.toHaveBeenCalled();
        expect(shown.findComponent({ name: "LinkOptions" }).exists()).toBe(true);
        expect(shown.find("[data-link-update]").exists()).toBe(false);

        await shown.find("[data-link-replace-confirm]").trigger("click");
        await flushPromises();

        expect(create).toHaveBeenCalledWith(expect.objectContaining({ generation: 7, withPassword: true }));
    });
});
