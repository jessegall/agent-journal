// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { defineComponent, h, nextTick, ref, shallowRef } from "vue";
import { beforeEach, describe, expect, it } from "vitest";
import type { StartedAgentStateData } from "@generated/types/chat";
import ChatTurnEntries from "./ChatTurnEntries.vue";

let drawnAgain: string[] = [];

const ChatTurn = defineComponent({
    props: [
        "turn",
        "conversation",
        "agentMessageStates",
        "childStates",
        "newestChildIds",
        "arrivedIds",
        "cardPlaces",
        "waitingIds",
        "held",
    ],
    updated() {
        drawnAgain.push(this.turn.entry.id);
    },
    render: () => h("div"),
});

const none = (): void => undefined;

function turnOf(id: string, type: string) {
    const entry = { id, type };

    return { entry, marks: [entry], showsName: false, isNewest: false, timeLine: null };
}

/** A chat of thirty marks with a message, a card and the work of one child agent among them. */
function draw() {
    const marks = Array.from({ length: 30 }, (_, index) => turnOf(`mark-${index}`, "mark"));
    const arrivedIds = shallowRef<ReadonlySet<string>>(new Set());
    const places = shallowRef({ emptyIds: new Set(), joinedIds: new Set(), openIds: new Set(), cards: new Map() });

    const turns = {
        turns: shallowRef([...marks, turnOf("m1", "message"), turnOf("c1", "card"), turnOf("w1", "work-message")]),
        shownEntries: shallowRef([]),
        arrivedIds,
        thought: ref(null),
        reply: ref(""),
        entriesBox: ref(null),
        startsBlock: ref(null),
        shownStarts: ref(null),
        places,
        toggleCard: none,
        openMark: none,
        readAgain: none,
        fadeWhereItStands: none,
        firstUntakenId: ref(null),
        changePlace: ref(null),
        newestChildIds: shallowRef(new Set()),
        pendingTimeLine: ref(null),
        isBlank: ref(false),
        landsAnew: () => false,
        isLit: () => false,
    };

    const writing = {
        pendingHere: ref(null),
        refusedHere: ref([]),
        waitingHere: ref([]),
        sentPercentage: ref(null),
        sendAgain: none,
        dropRefused: none,
        putBackRefused: none,
        replyTo: none,
        quote: none,
        startEdit: none,
        react: none,
    };

    const wrapper = shallowMount(ChatTurnEntries, {
        props: {
            conversation: { emptyText: "No messages yet" },
            agentBar: { change: null, thinkingLabel: "Thinking" },
            agentMessageStates: [],
            childStates: [],
            connection: null,
            turns,
            writing,
            isStartShowing: false,
        } as never,
        global: { stubs: { ChatTurn } },
    });

    return { wrapper, arrivedIds, places };
}

describe("ChatTurnEntries", () => {
    beforeEach(() => {
        drawnAgain = [];
    });

    it("draws only the work of child agents again for a step that came in", async () => {
        const { arrivedIds } = draw();

        arrivedIds.value = new Set(["mark-31"]);
        await nextTick();

        expect(drawnAgain).toEqual(["w1"]);
    });

    it("draws only the work of child agents again when one of them changes", async () => {
        const { wrapper } = draw();

        await wrapper.setProps({ childStates: [{ agentId: "a1" } as StartedAgentStateData] } as never);

        expect(drawnAgain).toEqual(["w1"]);
    });

    it("draws only the cards again when the dock changes", async () => {
        const { places } = draw();

        places.value = { ...places.value, cards: new Map([["c1", {}]]) };
        await nextTick();

        expect(drawnAgain).toEqual(["c1"]);
    });

    it("draws only the messages again when one of them waits", async () => {
        const { wrapper } = draw();

        await wrapper.setProps({ connection: { waitingIds: ["m1"], held: null } } as never);

        expect(drawnAgain).toEqual(["m1"]);
    });
});
