import { describe, expect, it, vi } from "vitest";

type Options = Record<string, unknown> & {
    onSuccess: (page: { flash: Record<string, unknown> }) => void;
    onError: (errors: Record<string, string>) => void;
    onNetworkError: () => boolean;
    onCancel: () => void;
};

const readReceipt = vi.fn();
const posts: Array<{ url: string; data: unknown; options: Options }> = [];

vi.mock("@inertiajs/vue3", () => ({
    useHttp: () => ({ get: readReceipt }),
    useForm: () => {
        let payload = () => ({});
        const form = {
            clearErrors: () => form,
            setError: () => form,
            transform: (read: () => object) => {
                payload = read;
                return form;
            },
            submit: ({ url }: { url: string }, options: Options) => posts.push({ url, data: payload(), options }),
        };

        return form;
    },
}));

const { keyedPost, useKeyedForm } = await import("./keyedPost");

describe("keyedPost", () => {
    it("posts once under its key with no optimistic update and settles accepted, refused and uncertain", () => {
        const outcome = {
            onAccepted: vi.fn(),
            onRefused: vi.fn(),
            onUncertain: vi.fn(),
        };

        keyedPost("/messages", { body: "Hi" }, "key-1", outcome, ["page"]);
        const { options } = posts[0];
        options.onSuccess({ flash: {} });
        options.onError({ session: "The agent now runs another session." });
        const showsErrorModal = options.onNetworkError();

        expect(options).toMatchObject({
            async: true,
            only: ["page"],
            errorBag: "key-1",
            headers: { "Idempotency-Key": "key-1" },
        });
        expect(options.optimistic).toBeUndefined();
        expect(outcome.onAccepted).toHaveBeenCalledOnce();
        expect(outcome.onRefused).toHaveBeenCalledWith("The agent now runs another session.", "session");
        expect(outcome.onUncertain).toHaveBeenCalledOnce();
        expect(showsErrorModal).toBe(false);
    });

    it("settles a send another visit cancelled as unanswered, so a read decides it", () => {
        const outcome = { onAccepted: vi.fn(), onRefused: vi.fn(), onUncertain: vi.fn() };

        keyedPost("/messages", { body: "Hi" }, "key-2", outcome);
        posts[posts.length - 1]?.options.onCancel();

        expect(outcome.onUncertain).toHaveBeenCalledOnce();
        expect(outcome.onAccepted).not.toHaveBeenCalled();
    });
});

describe("a keyed form", () => {
    it("checks the receipt, then retries the original key and fields even after editing", async () => {
        const { send, retry } = useKeyedForm();
        const fields = { document: { title: "First title" } };
        const key = "a-lost-request";
        const refused = vi.fn();

        send("/documents", fields, key, {
            onRefused: refused,
            onUncertain: vi.fn(),
        });

        const sent = posts.at(-1)!;
        sent.options.onNetworkError();
        fields.document.title = "An edited title";

        readReceipt.mockResolvedValueOnce("completed");
        await retry();

        expect(readReceipt).toHaveBeenLastCalledWith("/writes/receipts/a-lost-request");
        const retried = posts.at(-1)!;
        expect(retried.options.headers).toEqual({ "Idempotency-Key": key });
        expect(retried.data).toEqual({ document: { title: "First title" } });

        const other = useKeyedForm();
        const otherRefused = vi.fn();
        other.send("/other", fields, "other-request", { onRefused: otherRefused, onUncertain: vi.fn() });

        retried.options.onError({ title: "That title is already used." });
        expect(retried.options.errorBag).toBe(key);
        expect(posts.at(-1)?.options.errorBag).toBe("other-request");
        expect(refused).toHaveBeenCalledWith("That title is already used.", "title");
        expect(otherRefused).not.toHaveBeenCalled();
    });
});
