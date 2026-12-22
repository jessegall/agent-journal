// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, expect, test, vi } from "vitest";
import { useAgentActivity } from "./useAgentActivity";
import type { ChatAgentActivityData } from "@generated/types/chat";

const channel = vi.hoisted(() => ({ take: (_: unknown): void => undefined, reload: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload: channel.reload } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: unknown) => void) => {
        channel.take = listener;
    },
}));

beforeEach(() => channel.reload.mockReset());

function activityOf(key: string): ChatAgentActivityData {
    return { key, actorId: "01AGENT0000000000000000000", title: `Runs ${key}`, subject: null };
}

function shown(read: ChatAgentActivityData[] = []) {
    const props = reactive({ conversation: { key: "chat" }, agentActivity: read });
    let activity!: ReturnType<typeof useAgentActivity>;

    mount({
        setup() {
            activity = useAgentActivity(props as unknown as Parameters<typeof useAgentActivity>[0]);

            return () => null;
        },
    });

    return { props, activity };
}

test("shows the activities a broadcast brings, without asking for them", () => {
    const { activity } = shown([activityOf("one")]);

    channel.take({ inboxId: "chat", activities: [activityOf("one"), activityOf("two")] });

    expect(activity.value.map(({ key }) => key)).toEqual(["one", "two"]);
    expect(channel.reload).not.toHaveBeenCalled();
});

test("reads the activities again when a broadcast brings none", () => {
    shown();

    channel.take({ inboxId: "chat" });

    expect(channel.reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["agentActivity"] }));
});

test("leaves a broadcast of another chat alone", () => {
    const { activity } = shown([activityOf("one")]);

    channel.take({ inboxId: "other", activities: [activityOf("two")] });

    expect(activity.value.map(({ key }) => key)).toEqual(["one"]);
});

test("shows what the page read again", async () => {
    const { props, activity } = shown([activityOf("one")]);

    props.agentActivity = [activityOf("three")];
    await nextTick();

    expect(activity.value.map(({ key }) => key)).toEqual(["three"]);
});
