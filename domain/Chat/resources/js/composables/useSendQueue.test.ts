import { translate } from "@shared/translate";
// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { defineComponent, nextTick, reactive, ref } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";

type Submission = {
    values: unknown;
    options: {
        onSuccess: () => void;
        onError: (errors: Record<string, string>) => void;
        onFinish: () => void;
        onHttpException: (response: { status: number }) => void;
        onNetworkError: () => unknown;
    };
};

const submissions: Submission[] = [];
const reports: Record<string, unknown>[] = [];

/** Who waits for the live connection to come back. */
const followers = new Set<(status: string) => void>();

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({
        connector: {
            onConnectionChange: (follower: (status: string) => void) => {
                followers.add(follower);

                return () => followers.delete(follower);
            },
        },
    }),
}));
vi.mock("@shared/fileStorage", async () => (await import("@shared/testing/memoryFiles")).memoryFiles);
vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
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
const { memoryFiles } = await import("@shared/testing/memoryFiles");
const { unsentMessages } = await import("../outbox");
const { ownFile } = await import("@shared/ownFiles");
const chat = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const storageKey = `private:chat-outbox:${chat}`;

enableAutoUnmount(afterEach);

beforeEach(() => {
    submissions.length = 0;
    reports.length = 0;
    followers.clear();
    openChat.value = chat;
    editingKey = null;
    memoryFiles.kept.clear();
    memoryFiles.isRefused = false;
    window.localStorage.clear();
});

afterEach(() => vi.useRealTimers());

const openChat = ref(chat);

/** The message that is being changed in the box. */
let editingKey: string | null = null;

/** The box of the queue opened last, to close it as a minimised window does. */
let lastMounted: ReturnType<typeof mount>;

function openQueue(
    afterStop = (goOn: () => void): void => goOn(),
    seen = (): string[] => [],
): ReturnType<typeof useSendQueue> {
    let queue!: ReturnType<typeof useSendQueue>;

    lastMounted = mount(
        defineComponent(() => {
            queue = useSendQueue({
                chatKey: () => openChat.value,
                entries: () => [],
                changeMessage: vi.fn(),
                editingKey: () => editingKey,
                afterStop,
                onSend: vi.fn(),
                seen,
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

    expect(submissions.at(-1)).toMatchObject({ options: { async: true, only: ["newestEntries", "composerTop"] } });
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

it("sends an unanswered message again five times with growing pauses, and only then says it was not sent", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    for (const pause of [1000, 3000, 8000, 20000, 45000]) {
        const requestCount = submissions.length;
        submissions.at(-1)?.options.onFinish();
        expect(queue.isSendingAgain.value).toBe(true);
        expect(queue.pendingHere.value?.body).toBe("Hello");
        expect(queue.refusedHere.value).toHaveLength(0);

        vi.advanceTimersByTime(pause - 1);
        expect(submissions).toHaveLength(requestCount);

        vi.advanceTimersByTime(1);
        expect(submissions).toHaveLength(requestCount + 1);
    }

    expect(submissions.map(({ values }) => values)).toEqual(Array(6).fill(submissions[0].values));
    submissions[5].options.onFinish();
    vi.advanceTimersByTime(600_000);

    expect(submissions).toHaveLength(6);
    expect(queue.isSendingAgain.value).toBe(false);
    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Hello" }, reason: null }]);
    // A page that is loaded anew shows it as refused again, and sends nothing by itself.
    expect(unsentMessages(chat)).toMatchObject([{ body: "Hello", refusal: { reason: null } }]);
});

it.each([
    ["the network is back", (): boolean => window.dispatchEvent(new Event("online"))],
    ["the live connection is back", (): void => followers.forEach((follower) => follower("connected"))],
])("sends again at once when %s, and once only", (_, comeBack) => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());
    submissions[0].options.onFinish();

    comeBack();
    comeBack();
    vi.advanceTimersByTime(60_000);

    expect(submissions).toHaveLength(2);
    expect(followers.size).toBe(0);
});

it.each([403, 404, 413, 422])("never sends again what the journal answers with %i", (status) => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    submissions[0].options.onHttpException({ status });
    submissions[0].options.onFinish();
    vi.advanceTimersByTime(600_000);

    expect(submissions).toHaveLength(1);
    expect(queue.refusedHere.value).toHaveLength(1);
});

it.each([408, 429, 502, 503, 504])("sends again what is answered with %i", (status) => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    submissions[0].options.onHttpException({ status });
    submissions[0].options.onFinish();
    vi.advanceTimersByTime(1000);

    expect(submissions).toHaveLength(2);
    expect(queue.refusedHere.value).toHaveLength(0);
});

it("sends files that took long again when the journal was away", () => {
    vi.useFakeTimers();
    const queue = openQueue();
    queue.files.value = [new File(["12345"], "film.mov")];
    queue.send(null, (send) => send());

    vi.advanceTimersByTime(40_000);
    submissions[0].options.onHttpException({ status: 503 });
    submissions[0].options.onFinish();
    vi.advanceTimersByTime(1000);

    expect(submissions).toHaveLength(2);
});

it("sends a chosen file from bytes the page holds, also when it was sent before those were read", async () => {
    vi.useFakeTimers({ toFake: ["setTimeout", "clearTimeout"] });
    const queue = openQueue();
    const chosen = new File(["12345"], "shot.png");
    queue.files.value = [chosen];
    queue.send(null, (send) => send());
    await vi.waitFor(() => expect(ownFile(chosen)).not.toBe(chosen));

    submissions[0].options.onFinish();
    vi.advanceTimersByTime(1000);

    expect((submissions[1].values as { files: File[] }).files[0]).toBe(ownFile(chosen));
});

it("keeps a press that did not arrive to itself, as it sends it again", () => {
    const queue = openQueue();
    queue.body.value = "Hello";
    queue.send(null, (send) => send());

    expect(submissions[0].options.onNetworkError()).toBe(false);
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

it("sends a message with its files again by itself after a reload", async () => {
    const file = new File(["12345"], "film.mov");
    const beforeReload = openQueue(() => {});
    beforeReload.body.value = "Look";
    beforeReload.files.value = [file];
    beforeReload.send(null, (send) => send());
    await vi.waitFor(() => expect(memoryFiles.kept.size).toBe(1));

    const queue = openQueue();
    queue.sendUnsent();
    queue.sendUnsent();

    await vi.waitFor(() => expect(submissions).toHaveLength(1));
    expect(submissions[0].values).toMatchObject({ body: "Look", files: [file] });

    submissions[0].options.onSuccess();
    submissions[0].options.onFinish();

    expect(unsentMessages(chat)).toEqual([]);
    await vi.waitFor(() => expect(memoryFiles.kept.size).toBe(0));
});

it("sends what stood above the box at the press, and takes the new one when asked to send again", () => {
    let shown = ["first"];
    const queue = openQueue(
        (send) => send(),
        () => shown,
    );
    queue.body.value = "Hello";
    queue.send(null, (send) => {
        shown = ["first", "second"];
        send();
    });

    expect(submissions.at(-1)!.values).toMatchObject({ seen: ["first"] });
});

it("asks after a reload what to do with a message whose files the browser refused to keep", async () => {
    memoryFiles.isRefused = true;

    const beforeReload = openQueue(() => {});
    beforeReload.body.value = "Look";
    beforeReload.files.value = [new File(["12345"], "film.mov")];
    beforeReload.send(null, (send) => send());

    await vi.waitFor(() => expect(beforeReload.losesUnsent.value).toBe(true));

    const queue = openQueue();
    queue.sendUnsent();

    await vi.waitFor(() => expect(queue.refusedHere.value).toHaveLength(1));
    expect(queue.refusedHere.value).toMatchObject([
        { sent: { body: "Look", files: [] }, reason: translate("chat.frontend.exports.conversation.files_gone") },
    ]);
    expect(submissions).toHaveLength(0);
});

it("shows a message the journal did not take again after a reload, with why", () => {
    const beforeReload = openQueue();
    beforeReload.body.value = "Too long";
    beforeReload.send(null, (send) => send());
    submissions[0].options.onError({ body: "It is too long." });
    submissions[0].options.onFinish();

    const queue = openQueue();
    queue.sendUnsent();

    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Too long" }, reason: "It is too long." }]);
    expect(submissions).toHaveLength(1);
});

it("waits with a message that was being changed as the page was loaded anew", () => {
    window.localStorage.setItem(storageKey, JSON.stringify([{ key: "k1", chat, body: "First", replyTo: null }]));
    editingKey = "k1";

    const queue = openQueue();
    queue.sendUnsent();

    expect(submissions).toHaveLength(0);

    editingKey = null;
    queue.changeUnsent("k1", "Better");
    queue.resume();

    expect(submissions[0].values).toMatchObject({ key: "k1", body: "Better" });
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

    for (const delay of [1000, 3000, 8000, 20000, 45000, 0]) {
        submissions.at(-1)?.options.onFinish();
        vi.advanceTimersByTime(delay);
    }

    expect(queue.refusedHere.value).toHaveLength(1);

    openChat.value = "01JBBBBBBBBBBBBBBBBBBBBBBB";
    await nextTick();

    expect(queue.refusedHere.value).toHaveLength(0);
});

it("still sends a message that waits for its retry once its chat is closed, and shows one that fails", () => {
    vi.useFakeTimers();
    const closed = openQueue();
    closed.body.value = "Hello";
    closed.send(null, (send) => send());
    submissions[0].options.onFinish();
    lastMounted.unmount();

    const queue = openQueue();
    queue.sendUnsent();

    expect(submissions).toHaveLength(1);

    vi.advanceTimersByTime(1000);

    expect(submissions).toHaveLength(2);
    expect(submissions[1].values).toEqual(submissions[0].values);

    submissions[1].options.onError({ body: "No." });
    submissions[1].options.onFinish();

    expect(queue.refusedHere.value).toMatchObject([{ sent: { body: "Hello" }, reason: "No." }]);
});
