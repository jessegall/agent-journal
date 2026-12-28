// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, expect, test, vi } from "vitest";
import { conversationHost } from "../conversationHost";
import { useAgentActivity } from "./useAgentActivity";
import type { ChatAgentActivityData } from "@generated/types/chat";

const channel = vi.hoisted(() => ({ take: (_: unknown): void => undefined, gather: vi.fn() }));

vi.mock("@shared/liveReloadQueue", () => ({ liveReloads: { gather: channel.gather } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        channel.take = listener;
    },
}));

beforeEach(() => channel.gather.mockReset());

function activityOf(key: string): ChatAgentActivityData {
    return { key, actorId: "01AGENT0000000000000000000", title: `Runs ${key}`, subject: null };
}

function shown(read: ChatAgentActivityData[] = [], provide = {}) {
    const props = reactive({ conversation: { key: "chat" }, agentActivity: read });
    let activity!: ReturnType<typeof useAgentActivity>;

    const component = {
        setup() {
            activity = useAgentActivity(props as unknown as Parameters<typeof useAgentActivity>[0]);

            return () => null;
        },
    };

    mount(component, { global: { provide } });

    return { props, activity };
}

test("adds the activity a broadcast brings, without asking for the others", () => {
    const { activity } = shown([activityOf("one")]);

    channel.take({ inboxId: "chat", activity: activityOf("two") });

    expect(activity.value.map(({ key }) => key)).toEqual(["one", "two"]);

    channel.take({ inboxId: "chat", activity: activityOf("two") });

    expect(activity.value.map(({ key }) => key)).toEqual(["one", "two"]);
    expect(channel.gather).not.toHaveBeenCalled();
});

test("begins anew with the first activity of a run", () => {
    const { activity } = shown([activityOf("one")]);

    channel.take({ inboxId: "chat", activity: activityOf("two"), isFirst: true });

    expect(activity.value.map(({ key }) => key)).toEqual(["two"]);
});

test("reads the activities again when a broadcast brings none", () => {
    shown();

    channel.take({ inboxId: "chat" });

    expect(channel.gather).toHaveBeenCalledWith(["agentActivity"]);
});

test("reads the activities of its own chat again in a window over another page", () => {
    const host = { isWindow: true, nameOf: (value: string) => `openConversations.chat.${value}`, holds: () => true };

    shown([], { [conversationHost as symbol]: host });
    channel.take({ inboxId: "chat" });

    expect(channel.gather).toHaveBeenCalledWith(["openConversations.chat.agentActivity"]);
});

test("leaves a broadcast of another chat alone", () => {
    const { activity } = shown([activityOf("one")]);

    channel.take({ inboxId: "other", activity: activityOf("two") });

    expect(activity.value.map(({ key }) => key)).toEqual(["one"]);
});

test("shows what the page read again", async () => {
    const { props, activity } = shown([activityOf("one")]);

    props.agentActivity = [activityOf("three")];
    await nextTick();

    expect(activity.value.map(({ key }) => key)).toEqual(["three"]);
});
