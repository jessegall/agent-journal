// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { RecordCardData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    http: { onRequest: () => () => undefined },
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));
vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => ({ template: "<p>Body</p>", props: ["card"] }) }));
vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));
vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ linkOf: () => undefined, choose: vi.fn() }) }));

const { default: CollapsibleRecordCard } = await import("./CollapsibleRecordCard.vue");

const VALUE = {
    text: null,
    elapsedMs: 8000,
    runningSince: null,
    phrase: "Passed · :time",
    tone: "quiet",
    progress: null,
    processId: null,
    memory: { words: "332 MB", source: "Measured" },
    isWaitingForViewer: false,
};

const RUNNING = {
    label: "Test",
    title: "npm run build",
    icon: "command",
    badge: { label: "Running", tone: "busy" },
    status: "open",
    href: "/chats/1/terminal/2",
    contextMenu: null,
    iconStatus: "working",
    body: { owner: "Chat", path: "exports/CommandCardBody" },
    value: { ...VALUE, tone: "busy", progress: { percentage: 45, step: 2 } },
    action: { label: "Stop", href: "/stop", method: "post", icon: null, isDangerous: false, confirm: null },
    isActionForWriters: false,
    standsInChat: true,
} as unknown as RecordCardData;

const ENDED = { ...RUNNING, status: "ended", iconStatus: "done", badge: { label: "Passed", tone: "good" }, value: VALUE };
const WAITING = {
    ...RUNNING,
    body: null,
    action: null,
    standsInChat: false,
    iconStatus: "waiting",
    author: { label: "Ada", href: "/agents/ada" },
    value: { ...VALUE, text: "Waits for you", tone: "waiting", isWaitingForViewer: true },
};

/** The element with all below it: its tag, classes and attributes in a fixed order, and its own text. */
function outlineOf(element: Element, depth = 0): string {
    const classes = [...element.classList].sort().join(" ");
    const attributes = [...element.attributes]
        .filter(({ name }) => name !== "class")
        .map(({ name, value }) => `${name}="${value.replace(/v-\d+(-\d+)*/g, "id")}"`)
        .sort();

    const own = [...element.childNodes]
        .filter((node) => node.nodeType === 3)
        .map((node) => node.textContent?.trim())
        .filter(Boolean)
        .join(" ");

    const line = [element.tagName.toLowerCase(), `[${classes}]`, ...attributes, own].filter(Boolean).join(" ");

    return [
        "  ".repeat(depth) + line,
        ...[...element.children].map((child) => outlineOf(child, depth + 1)),
    ].join("\n");
}

function draw(card: unknown, props: Record<string, unknown> = {}): string {
    const open = ref(props.open === true);
    const shown = mount(CollapsibleRecordCard, {
        props: { card: card as RecordCardData, ...props, open: open.value },
        slots: { controls: "<i data-control></i>" },
    });

    return outlineOf(shown.element as Element);
}

describe("the card of a record in the chat and in its dock", () => {
    it("is drawn the same as ever, closed and open, in every state", () => {
        expect(draw(RUNNING)).toMatchSnapshot("a process that runs");
        expect(draw(RUNNING, { open: true })).toMatchSnapshot("a process that runs, open");
        expect(draw(ENDED)).toMatchSnapshot("a process that passed");
        expect(draw(WAITING)).toMatchSnapshot("a record that waits, without a body");
        expect(draw(ENDED, { open: true, isInWindow: true })).toMatchSnapshot("in a window");
    });
});
