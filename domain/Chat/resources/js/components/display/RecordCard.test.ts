// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { defineComponent, h, nextTick, ref } from "vue";
import type { RecordCardData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined },
    Link: defineComponent({
        props: ["href"],
        setup:
            (props, { slots }) =>
            () =>
                h("a", { href: props.href }, slots),
    }),
}));

const Body = defineComponent({
    props: ["card"],
    emits: ["changed"],
    setup:
        (props, { emit }) =>
        () =>
            h("button", { onClick: () => emit("changed") }, props.card.title.length),
});
vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => Body }));

const { default: RecordCard } = await import("./RecordCard.vue");
const { mayWriteInChat } = await import("../../chatWriting");
const { menuHosted } = await import("@shared/testing/pageActionHost");
const { provideMenuHost } = await import("@shared/useContextMenu");

const card = {
    label: "Note 7",
    title: "Write the tests",
    icon: "file" as const,
    badge: { label: "Started", tone: "busy" as const, href: null },
    status: "open" as const,
    href: "/notes/7",
    contextMenu: { mark: "record/note:7" },
    iconStatus: null,
    action: null,
    isActionForWriters: false,
};

describe("RecordCard", () => {
    it("shows what the record is called, its title, its status as the mark on its icon and its value", () => {
        const marked = {
            ...card,
            iconStatus: "failed" as const,
            value: {
                text: "3 of 5",
                elapsedMs: null,
                runningSince: null,
                phrase: null,
                tone: "quiet" as const,
                progress: null,
                processId: null,
            },
        };
        const shown = mount(menuHosted(RecordCard), { props: { card: marked } });

        expect(shown.text()).toContain("Write the tests");
        expect(shown.get("[data-icon-corner]").attributes("aria-label")).toBe("Started");
        expect(shown.get("[data-record-card-value]").text()).toBe("3 of 5");
        expect(shown.find("[data-state-badge]").exists()).toBe(false);
        expect(shown.get("a").attributes("href")).toBe("/notes/7");
        expect(shown.find("article > button").exists()).toBe(false);
    });

    it("draws the part of its domain and passes on that it changed the record", async () => {
        const body = { owner: "Notes", path: "exports/NoteCardBody" };
        const shown = mount(menuHosted(RecordCard), { props: { card: { ...card, body } } });

        await shown.findAll("button").at(-1)!.trigger("click");

        expect(shown.findComponent(RecordCard).emitted("changed")).toHaveLength(1);
    });

    it("marks its body with its record's menu, has dots named after it, and closes an open menu when the record changes", async () => {
        let host: ReturnType<typeof provideMenuHost> | null = null;
        const shown = ref<RecordCardData>({ ...card });
        const Shell = defineComponent({
            setup: () => {
                host = provideMenuHost();

                return () => h(RecordCard, { card: shown.value });
            },
        });
        const view = mount(Shell, { attachTo: document.body });
        const article = view.get("[data-record-card]").element as HTMLElement;

        expect(article.dataset.contextMenu).toMatch(/^instance\//);
        expect(view.get("[data-item-menu]").attributes("aria-label")).toContain("Note 7");

        host!.open(
            { mark: article.dataset.contextMenu!, element: article, opener: article },
            { left: 0, top: 0 },
            null,
        );
        shown.value = {
            ...card,
            status: "ended" as const,
            badge: { label: "Done", tone: "busy" as const, href: null },
        };
        await nextTick();

        expect(host!.opened.value).toBeNull();
        view.unmount();
    });

    it("offers what only writers can do to who may write in the chat, and not to who reads along", () => {
        const stoppable = { ...card, action: { label: "Stop" }, isActionForWriters: true } as RecordCardData;
        const offered = (mayWrite: boolean) =>
            mount(menuHosted(RecordCard), {
                props: { card: stoppable },
                global: { provide: { [mayWriteInChat as symbol]: ref(mayWrite) }, stubs: { PageActionButton: true } },
            })
                .find("[data-record-card-action]")
                .exists();

        expect(offered(true)).toBe(true);
        expect(offered(false)).toBe(false);
    });
});
