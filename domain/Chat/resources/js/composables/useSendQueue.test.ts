// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { defineComponent, nextTick, reactive, ref } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";

type Submission = {
    values: unknown;
    options: { onSuccess: () => void; onFinish: () => void; onHttpException: (response: { status: number }) => void };
};

const submissions: Submission[] = [];
const reports: Record<string, unknown>[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useHttp: (data: Record<string, unknown>) =>
        reactive({
            ...data,
            post(url: string) {
                const { files, bytes, seconds, status } = this as Record<string, unknown>;
                reports.push({ url, files, bytes, seconds, status });

                return Promise.resolve();
            },
        }),
    useForm: (data: Record<string, unknown>) =>
        reactive({
            ...data,
            processing: false,
            progress: null,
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
const { unsentMessages } = await import("../outbox");
const chat = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const storageKey = `private:chat-outbox:${chat}`;

enableAutoUnmount(afterEach);

beforeEach(() => {
    submissions.length = 0;
    reports.length = 0;
    openChat.value = chat;
    window.localStorage.clear();
});

afterEach(() => vi.useRealTimers());

const openChat = ref(chat);

function openQueue(afterStop = (goOn: () => void): void => goOn()): ReturnType<typeof useSendQueue> {
    let queue!: ReturnType<typeof useSendQueue>;

    mount(
        defineComponent(() => {
            queue = useSendQueue({
                chatKey: () => openChat.value,
                entries: () => [],
                changeMessage: vi.fn(),
                editingKey: () => null,
                hasReply: () => false,
                afterStop,
                onSend: vi.fn(),
            });

            return () => null;
        }),
    );

    return queue;
}

it("sends a message beside what is still on its way, so it never cuts off a stop", () => {
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    expect(submissions.at(-1)).toMatchObject({ options: { async: true } });
});

it("shows a message at once, and sends it as it reads then once the stop before it has arrived", () => {
    let arrive = (): void => {};
    const queue = openQueue((goOn) => (arrive = goOn));
    queue.body.value = "Go on";
    queue.send(null, (send) => send());

    expect(queue.pendingHere.value?.body).toBe("Go on");
    expect(submissions).toHaveLength(0);

    arrive();

    expect(submissions).toMatchObject([{ values: { body: "Go on" } }]);
});

it("retries an unanswered send with the same values and refuses it only after the last attempt", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    for (const delay of [1000, 3000, 8000]) {
        const requestCount = submissions.length;
        submissions.at(-1)?.options.onFinish();
        expect(queue.refusedHere.value).toHaveLength(0);

        vi.advanceTimersByTime(delay - 1);
        expect(submissions).toHaveLength(requestCount);

        vi.advanceTimersByTime(1);
        expect(submissions).toHaveLength(requestCount + 1);
    }

    expect(submissions.map(({ values }) => values)).toEqual(Array(4).fill(submissions[0].values));
    submissions[3].options.onFinish();

    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Hello" }, reason: null }]);
    expect(window.localStorage.getItem(storageKey)).toBeNull();
});

it("does not send files again that took long, and keeps them with the message for Try again", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    const file = new File(["12345"], "film.mov");
    queue.body.value = "Look";
    queue.files.value = [file];
    queue.send(null, (send) => send());

    vi.advanceTimersByTime(40_000);
    submissions[0].options.onHttpException({ status: 500 });
    submissions[0].options.onFinish();
    vi.advanceTimersByTime(60_000);

    expect(submissions).toHaveLength(1);
    expect(queue.pendingHere.value).toBeNull();
    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Look" }, reason: "Upload failed" }]);

    queue.sendAgain(queue.refusedHere.value[0].sent.key);

    expect(queue.refusedHere.value).toHaveLength(0);
    expect(submissions).toHaveLength(2);
    expect((submissions[1].values as { files: File[] }).files).toEqual([file]);
});

it("sends files again by itself when the journal refused them at once", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.files.value = [new File(["12345"], "film.mov")];
    queue.send(null, (send) => send());

    submissions[0].options.onHttpException({ status: 503 });
    submissions[0].options.onFinish();
    vi.advanceTimersByTime(1000);

    expect(submissions).toHaveLength(2);
    expect(queue.refusedHere.value).toHaveLength(0);
});

it("tells the journal once of a message that did not arrive, without its words", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Secret words";
    queue.files.value = [new File(["12345"], "film.mov")];
    queue.send(null, (send) => send());

    vi.advanceTimersByTime(40_000);
    submissions[0].options.onHttpException({ status: 500 });
    submissions[0].options.onFinish();

    expect(reports).toEqual([{ url: `/chats/${chat}/lost-messages`, files: 1, bytes: 5, seconds: 40, status: 500 }]);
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

it("keeps the words of a message with files, and after a reload asks what to do with them", () => {
    const beforeReload = openQueue(() => {});
    beforeReload.body.value = "Look";
    beforeReload.files.value = [new File(["12345"], "film.mov")];
    beforeReload.send(null, (send) => send());

    expect(unsentMessages(chat)).toMatchObject([{ body: "Look", hadFiles: true }]);

    const queue = openQueue();
    queue.sendUnsent();
    queue.sendUnsent();

    expect(submissions).toHaveLength(0);
    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Look", files: [] }, reason: "Files are gone" }]);

    queue.sendAgain(queue.refusedHere.value[0].sent.key);

    expect(unsentMessages(chat)).toMatchObject([{ body: "Look", hadFiles: false }]);

    submissions[0].options.onSuccess();
    submissions[0].options.onFinish();

    expect(unsentMessages(chat)).toEqual([]);
});

it("keeps the words of a refused message with files until it is discarded", () => {
    const queue = openQueue();
    queue.body.value = "Look";
    queue.files.value = [new File(["12345"], "film.mov")];
    queue.send(null, (send) => send());

    submissions[0].options.onHttpException({ status: 413 });
    submissions[0].options.onFinish();

    expect(unsentMessages(chat)).toMatchObject([{ body: "Look" }]);

    queue.dropRefused(queue.refusedHere.value[0].sent.key);

    expect(unsentMessages(chat)).toEqual([]);
});

it("does not call files gone while this page still sends them", () => {
    const closed = openQueue();
    closed.body.value = "Look";
    closed.files.value = [new File(["12345"], "film.mov")];
    closed.send(null, (send) => send());

    const queue = openQueue();
    queue.sendUnsent();

    expect(queue.refusedHere.value).toHaveLength(0);
    expect(submissions).toHaveLength(1);
});

it("shows a message on its way only in the chat it was written in", async () => {
    const queue = openQueue();
    queue.body.value = "For the first chat";
    queue.send(null, (send) => send());

    expect(queue.pendingHere.value?.body).toBe("For the first chat");

    openChat.value = "01JBBBBBBBBBBBBBBBBBBBBBBB";
    await nextTick();

    expect(queue.pendingHere.value).toBeNull();

    openChat.value = chat;
    await nextTick();

    expect(queue.pendingHere.value?.body).toBe("For the first chat");
});

it("shows a refused message only in the chat it was written in", async () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Never arrives";
    queue.send(null, (send) => send());

    for (const delay of [1000, 3000, 8000, 0]) {
        submissions.at(-1)?.options.onFinish();
        vi.advanceTimersByTime(delay);
    }

    expect(queue.refusedHere.value).toHaveLength(1);

    openChat.value = "01JBBBBBBBBBBBBBBBBBBBBBBB";
    await nextTick();

    expect(queue.refusedHere.value).toHaveLength(0);
});
