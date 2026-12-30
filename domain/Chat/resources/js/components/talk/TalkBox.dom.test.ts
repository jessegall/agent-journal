// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { StartedAgentStateData, TalkEntryData } from "@generated/types/chat";
import { mayWriteInChat, quoteInChat } from "../../chatWriting";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: StartedAgentBox } = await import("./TalkBox.vue");

// The same time of day on the clock of every machine.
const at = new Date(2026, 11, 21, 4, 41).toISOString();

const author = (name: string) => ({ name, initials: name[0], mark: null, isPerson: false, journalName: null });

function entryOf(id: string, given: object = {}, entry: object = {}): TalkEntryData {
    return {
        id,
        type: "talk",
        author: author("Juniper"),
        text: `Words of ${id}`,
        html: `<p>Words of ${id}</p>`,
        textBlocks: [],
        at,
        href: "/chats/a/subagents/wren",
        quote: "Juniper wrote",
        requestsAnswer: false,
        answered: null,
        message: {
            agentId: "wren",
            name: "Wren",
            agent: author("Juniper"),
            readers: [],
            between: "juniper wren",
            badge: null,
            type: "message",
            isByAssignee: false,
            title: null,
            mark: null,
            changes: null,
            state: null,
            ...given,
        },
        ...entry,
    } as unknown as TalkEntryData;
}

const starting = { agentId: "wren", status: "starting", label: "Starting" } as StartedAgentStateData;

const boxes = {
    delivered: { entry: entryOf("1"), earlier: [], state: starting },
    earlier: { entry: entryOf("2"), earlier: [entryOf("1")], state: null },
    question: { entry: entryOf("3", { isByAssignee: true }, { requestsAnswer: true }), earlier: [], state: null },
    report: {
        entry: entryOf("4", { type: "report", isByAssignee: true, changes: "5 files changed" }),
        earlier: [],
        state: null,
    },
    wordless: { entry: entryOf("5", {}, { text: "" }), earlier: [], state: null },
};

it.each(Object.entries(boxes))("draws a box the same: %s", (_name, props) => {
    const box = mount(StartedAgentBox, {
        props,
        global: { provide: { [quoteInChat as symbol]: () => undefined, [mayWriteInChat as symbol]: { value: true } } },
    });

    const attributes = [...box.element.querySelectorAll("*"), box.element].map((element) =>
        [...element.attributes].map(({ name, value }) => `${name}=${value.replace(at, "the moment")}`).sort(),
    );

    expect({ text: box.text(), attributes }).toMatchSnapshot();
});
