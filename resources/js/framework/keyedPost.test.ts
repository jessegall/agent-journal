import { beforeEach, describe, expect, it, vi } from "vitest";

type Options = Record<string, unknown> & {
    errorBag: string;
    headers: Record<string, string>;
    onFlash: (flash: Record<string, unknown>) => void;
    onSuccess: (page: { flash: Record<string, unknown> }) => void;
    onError: (errors: Record<string, string>) => void;
    onHttpException: (response: { status: number; data: string | Record<string, unknown> }) => boolean;
    onNetworkError: () => boolean;
    onFinish: () => void;
};

type ReceiptRead = (url: string, options: { onSuccess: (body: unknown, response: { status: number }) => void }) => void;

const receipts: string[] = [];
let receiptReply: { status: number; body: unknown } = { status: 204, body: null };
const posts: Array<{ url: string; data: unknown; options: Options; finish: () => void }> = [];

// The form is reactive as Inertia's is, so the keyed form's busy state follows its processing.
vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");

    return {
    useHttp: () => ({
        get: (async (url, options) => {
            receipts.push(url);
            options.onSuccess(receiptReply.body, { status: receiptReply.status });
        }) as ReceiptRead,
    }),
    useForm: () => {
        let payload = () => ({});
        const form = reactive({
            processing: false,
            clearErrors: () => form,
            setError: vi.fn(() => form),
            transform: (read: () => object) => {
                payload = read;
                return form;
            },
            submit: ({ url }: { url: string }, options: Options) => {
                form.processing = true;
                const finish = () => {
                    form.processing = false;
                    options.onFinish();
                };
                posts.push({ url, data: payload(), options, finish });
            },
        });

        return form;
    },
    };
});

const { decodeReceipt, keyedPost, useKeyedForm } = await import("./keyedPost");

function outcome() {
    return { onAccepted: vi.fn(), onRefused: vi.fn(), onConflict: vi.fn(), onUncertain: vi.fn() };
}

describe("keyedPost", () => {
    beforeEach(() => {
        posts.length = 0;
        receipts.length = 0;
    });

    it("posts once under its key and settles once, when it finishes", () => {
        const accepted = outcome();
        keyedPost("/messages", { body: "Hi" }, "key-1", accepted, ["page"]);
        const sent = posts[0];
        sent.options.onSuccess({ flash: { notice: "Sent" } });
        expect(accepted.onAccepted).not.toHaveBeenCalled();
        sent.finish();

        expect(sent.options).toMatchObject({ async: true, only: ["page"], errorBag: "key-1" });
        expect(sent.options.headers).toEqual({ "Idempotency-Key": "key-1" });
        expect(accepted.onAccepted).toHaveBeenCalledExactlyOnceWith({ notice: "Sent" });
        expect(accepted.onUncertain).not.toHaveBeenCalled();
    });

    it("settles a field error or a flashed refusal code as refused, with the code", () => {
        const field = outcome();
        keyedPost("/messages", {}, "key-2", field);
        posts[0].options.onError({ session: "The agent now runs another session." });
        posts[0].finish();
        const coded = outcome();
        keyedPost("/messages", {}, "key-3", coded);
        posts[1].options.onFlash({ refusal_code: "task-graph-changed" });
        posts[1].finish();

        expect(field.onRefused).toHaveBeenCalledWith("The agent now runs another session.", "session", null);
        expect(coded.onRefused).toHaveBeenCalledWith(null, null, "task-graph-changed");
    });

    it("settles a lost reply or a cancelled send as uncertain, and Inertia's location 409 is no conflict", () => {
        const lost = outcome();
        keyedPost("/messages", {}, "key-4", lost);
        const showsErrorModal = posts[0].options.onNetworkError();
        posts[0].finish();
        const relocated = outcome();
        keyedPost("/messages", {}, "key-5", relocated);
        posts[1].options.onHttpException({ status: 409, data: "" });
        posts[1].finish();
        const conflict = outcome();
        keyedPost("/messages", {}, "key-6", conflict);
        posts[2].options.onHttpException({ status: 409, data: { conflict: "graph" } });
        posts[2].finish();

        expect(showsErrorModal).toBe(false);
        expect(lost.onUncertain).toHaveBeenCalledOnce();
        expect(relocated.onUncertain).toHaveBeenCalledOnce();
        expect(relocated.onConflict).not.toHaveBeenCalled();
        expect(conflict.onConflict).toHaveBeenCalledOnce();
    });
});

describe("a keyed form", () => {
    beforeEach(() => {
        posts.length = 0;
        receipts.length = 0;
    });

    it("sends one intent for a double click, under a fresh key that is also its error bag", () => {
        const { send } = useKeyedForm();
        send("/documents", { title: "A" }, outcome());
        send("/documents", { title: "A" }, outcome());

        expect(posts).toHaveLength(1);
        expect(posts[0].options.errorBag).toBe(posts[0].options.headers["Idempotency-Key"]);
    });

    it("keeps the original key and body after a lost reply, and replays them once the receipt is read", async () => {
        const { send, retry, uncertain } = useKeyedForm();
        const fields = { document: { title: "First title" } };
        send("/documents", fields, outcome());
        const sent = posts[0];
        sent.options.onNetworkError();
        sent.finish();
        fields.document.title = "An edited title";
        send("/documents", fields, outcome());
        expect(posts).toHaveLength(1);

        receiptReply = { status: 200, body: "completed" };
        await retry();

        const key = sent.options.headers["Idempotency-Key"];
        expect(receipts).toEqual([`/writes/receipts/${key}`]);
        expect(posts[1].options.headers).toEqual({ "Idempotency-Key": key });
        expect(posts[1].data).toEqual({ document: { title: "First title" } });
        expect(uncertain.value).toBeUndefined();
    });

    it("replays a never-seen key, waits on a running one and asks a new intent for an expired one", async () => {
        const replies = [{ status: 204, body: null }, { status: 200, body: "taken" }, { status: 200, body: "expired" }];
        const settled = [];

        for (const reply of replies) {
            const keyed = useKeyedForm();
            keyed.send("/documents", { title: "A" }, outcome());
            posts.at(-1)!.finish();
            const before = posts.length;
            receiptReply = reply;
            await keyed.retry();
            settled.push([posts.length - before, keyed.uncertain.value === undefined]);
        }

        expect(settled).toEqual([[1, true], [0, false], [0, true]]);
    });

    it("keeps the guard on an unknown or malformed receipt", async () => {
        const keyed = useKeyedForm();
        keyed.send("/documents", { title: "A" }, outcome());
        posts[0].finish();
        receiptReply = { status: 200, body: "maybe" };
        await keyed.retry();

        expect(posts).toHaveLength(1);
        expect(keyed.uncertain.value).toBeDefined();
        expect(keyed.busy.value).toBe(true);
    });

    it("gives two forms with the same field names only their own errors", () => {
        const first = useKeyedForm();
        const second = useKeyedForm();
        const firstOutcome = outcome();
        const secondOutcome = outcome();
        first.send("/one", { title: "A" }, firstOutcome);
        second.send("/two", { title: "B" }, secondOutcome);
        posts[0].options.onError({ title: "That title is already used." });
        posts[0].finish();
        posts[1].finish();

        expect(posts[0].options.errorBag).not.toBe(posts[1].options.errorBag);
        expect(firstOutcome.onRefused).toHaveBeenCalledWith("That title is already used.", "title", null);
        expect(secondOutcome.onRefused).not.toHaveBeenCalled();
    });
});

describe("decodeReceipt", () => {
    it("reads only a 204 as absent and only a known status from a 200", () => {
        expect(decodeReceipt(204, null)).toBe("absent");
        expect(decodeReceipt(200, "refused")).toBe("refused");
        expect(decodeReceipt(200, null)).toBeNull();
        expect(decodeReceipt(500, "completed")).toBeNull();
    });
});
