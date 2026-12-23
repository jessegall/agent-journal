// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { defineComponent, reactive } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";

type Submission = {
    values: unknown;
    options: { onSuccess: () => void; onFinish: () => void };
};

const submissions: Submission[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) =>
        reactive({
            ...data,
            processing: false,
            transform(values: () => unknown) {
                return {
                    submit(_route: unknown, options: Submission["options"]) {
                        submissions.push({ values: values(), options });
                    },
                };
            },
        }),
}));

const { useSendQueue } = await import("./useSendQueue");
const chat = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const storageKey = `private:chat-outbox:${chat}`;

enableAutoUnmount(afterEach);

beforeEach(() => {
    submissions.length = 0;
    window.localStorage.clear();
});

afterEach(() => vi.useRealTimers());

function openQueue(): ReturnType<typeof useSendQueue> {
    let queue!: ReturnType<typeof useSendQueue>;

    mount(
        defineComponent(() => {
            queue = useSendQueue({
                chatKey: () => chat,
                entries: () => [],
                changeEntry: vi.fn(),
                editingKey: () => null,
                hasReply: () => false,
                onSend: vi.fn(),
            });

            return () => null;
        }),
    );

    return queue;
}

it("retries an unanswered send with the same values and refuses it only after the last attempt", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    for (const delay of [1000, 3000, 8000]) {
        const requestCount = submissions.length;
        submissions.at(-1)?.options.onFinish();
        expect(queue.refused.value).toHaveLength(0);

        vi.advanceTimersByTime(delay - 1);
        expect(submissions).toHaveLength(requestCount);

        vi.advanceTimersByTime(1);
        expect(submissions).toHaveLength(requestCount + 1);
    }

    expect(submissions.map(({ values }) => values)).toEqual(Array(4).fill(submissions[0].values));
    submissions[3].options.onFinish();

    expect(queue.refused.value).toMatchObject([{ sent: { body: "Hello" }, reason: null }]);
    expect(window.localStorage.getItem(storageKey)).toBeNull();
});

it("recovers a kept message only once per queue and clears it after success", () => {
    window.localStorage.setItem(storageKey, JSON.stringify([{ key: "k1", chat, body: "On its way", replyTo: null }]));
    const queue = openQueue();

    queue.sendUnsent();
    queue.sendUnsent();

    expect(submissions).toHaveLength(1);
    expect(submissions[0].values).toMatchObject({ key: "k1", body: "On its way", revision: 0 });
    expect(queue.waitingHere.value).toHaveLength(0);

    submissions[0].options.onSuccess();
    submissions[0].options.onFinish();

    expect(window.localStorage.getItem(storageKey)).toBeNull();
});
