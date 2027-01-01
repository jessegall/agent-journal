// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { VisitOptions } from "@inertiajs/core";
import type { ReceiverChoiceData, RecordReceiversData } from "@/generated/types/core";

type Post = { href: string; values: unknown; options: VisitOptions };

const posts: Post[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: {} }),
    router: {
        on: () => () => undefined,
        reload: vi.fn(),
        replaceProp: vi.fn(),
        post: (href: string, values: unknown, options: VisitOptions) => posts.push({ href, values, options }),
    },
}));

const { default: RecordReceiversDialog } = await import("./RecordReceiversDialog.vue");
const { useDialog } = await import("@shared/useDialog");
const { finishDialogRead } = await import("@shared/testing/openedDialog");
const { router } = await import("@inertiajs/vue3");

const REFERENCE = { key: "core.share", recordId: "note:1", component: { path: "components/dialog/Receivers" } };

let view: VueWrapper | undefined;

function choice(value: string, label: string, detail: string, isChosen = false): ReceiverChoiceData {
    return { value, label, detail, isChosen, icon: "agents", mark: null, isAgent: true };
}

function content(given: Partial<RecordReceiversData> = {}): RecordReceiversData {
    return {
        title: "Share",
        line: "Stock list",
        searchLabel: "Find an agent",
        emptyLabel: "No matches",
        groups: [
            { title: "Whole project", choices: [choice("project:1", "Bike shop", "")] },
            {
                title: "Agents",
                choices: [choice("actor:1", "Bolt", "Delivery days", true), choice("actor:2", "Tansy", "Second shop")],
            },
        ],
        action: "/actions/share",
        takesSeveral: true,
        submitLabel: null,
        clearLabel: "Stop sharing",
        keepLabel: null,
        field: "receiver",
        searchesServer: false,
        note: null,
        section: null,
        ...given,
    };
}

async function open(shown: RecordReceiversData): Promise<void> {
    useDialog().open(REFERENCE as never, { title: shown.title });
    view = mount(RecordReceiversDialog, { attachTo: document.body, props: { content: shown } });
    useDialog().take({ openedAs: { key: REFERENCE.key, recordId: REFERENCE.recordId } });
    finishDialogRead();
    await nextTick();
    await nextTick();
}

function find<TElement extends HTMLElement>(selector: string): TElement {
    const element = document.body.querySelector<TElement>(selector);

    if (element === null) throw new Error(`Nothing is drawn for ${selector}`);

    return element;
}

async function press(selector: string): Promise<void> {
    find(selector).click();
    await nextTick();
}

function shownReceivers(): (string | undefined)[] {
    return [...document.body.querySelectorAll<HTMLElement>("[data-receiver]")].map((row) => row.dataset.receiver);
}

afterEach(() => {
    view?.unmount();
    useDialog().close();
    document.body.innerHTML = "";
    posts.length = 0;
});

it("saves each choice of several at once, and the newest one after the save that runs", async () => {
    await open(content());

    await press("[data-receiver='actor:2'] input");
    await press("[data-receiver='project:1'] input");
    await press("[data-stop-sharing]");

    expect(posts.map((post) => post.values)).toEqual([{ audiences: ["actor:1", "actor:2"] }]);

    posts[0].options.onFinish?.({} as never);

    expect(posts.map((post) => post.values)).toEqual([{ audiences: ["actor:1", "actor:2"] }, { audiences: [] }]);
});

it("keeps a choice while it is on its way, also when what was read before it comes in", async () => {
    await open(content());

    await press("[data-receiver='actor:2'] input");
    await view?.setProps({ content: content() });

    expect(find<HTMLInputElement>("[data-receiver='actor:2'] input").checked).toBe(true);
});

it("finds an agent by its name or its chat, and says when nobody is found", async () => {
    await open(content());
    const search = find<HTMLInputElement>("[data-search-field] input");

    search.value = "second";
    search.dispatchEvent(new Event("input"));
    await nextTick();

    expect(shownReceivers()).toEqual(["actor:2"]);

    search.value = "nobody";
    search.dispatchEvent(new Event("input"));
    await nextTick();

    expect(find("[data-no-receivers]").textContent).toBe("No matches");
});

it("asks the server for the words and sends the choice under its field", async () => {
    vi.useFakeTimers();
    await open(content({ takesSeveral: false, submitLabel: "Dock in chat", field: "inbox", searchesServer: true }));
    vi.mocked(router.reload).mockClear();
    const search = find<HTMLInputElement>("[data-search-field] input");

    search.value = "nobody";
    search.dispatchEvent(new Event("input"));
    await vi.runAllTimersAsync();

    expect(vi.mocked(router.reload).mock.calls[0]?.[0]).toMatchObject({
        only: ["dialog.groups"],
        data: { words: "nobody" },
    });
    expect(shownReceivers()).toEqual(["project:1", "actor:1", "actor:2"]);

    await press("[data-receiver='actor:2'] input");
    await press("[data-hand-over]");

    expect(posts.at(-1)?.values).toMatchObject({ inbox: "actor:2" });
    vi.useRealTimers();
});

it("hands over to the one chosen, still shared with who had it unless that is taken off", async () => {
    await open(
        content({
            takesSeveral: false,
            clearLabel: null,
            submitLabel: "Hand over",
            keepLabel: "Keep shared with Wren",
        }),
    );

    await press("[data-receiver='actor:2'] input");
    await press("[data-hand-over]");

    expect(posts.at(-1)?.values).toEqual({ receiver: "actor:2", staysShared: true });

    posts[0].options.onFinish?.({} as never);
    await press("[data-keep-shared] input");
    await press("[data-hand-over]");

    expect(posts.at(-1)?.values).toEqual({ receiver: "actor:2", staysShared: false });
});

it("asks first which way to share when there is a second one, and goes back from either", async () => {
    await open(
        content({
            section: {
                component: { path: "components/dialog/Missing" },
                content: {},
                label: "Public link",
                line: "Anyone with the link",
                icon: "link",
                activeUntil: null,
                isUnderWay: false,
            },
        } as never),
    );

    expect(shownReceivers()).toEqual([]);

    await press("[data-share-agents]");

    expect(shownReceivers().length).toBe(3);

    await press("[data-share-back]");

    expect(shownReceivers()).toEqual([]);
    expect(find("[data-share-section]").textContent).toContain("Anyone with the link");
});
