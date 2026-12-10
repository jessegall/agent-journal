import { describe, expect, it, vi } from "vitest";
import { declaredStyles } from "@shared/testing/driverStyles";

vi.mock("@generated/routes/accounts", () => ({
    challenge: ({ attempt }: { attempt: string }) => ({
        url: `/accounts/sign-ins/${attempt}/challenge`,
    }),
}));
const post = vi.fn();
const cancel = vi.fn();
const request = { post, cancel, response: null };
vi.mock("@inertiajs/vue3", () => ({ useHttp: () => request }));

const { challengeReadFor, rejoinableAttempt, codeDirection, isLive } = await import("./signIn");

function attempt(fields: Record<string, unknown>) {
    return {
        id: "a",
        driver: "claude-code",
        type: "new_account",
        label: "Work",
        accountId: null,
        status: "waiting",
        expiresAt: "2026-11-19T16:00:00+00:00",
        ...fields,
    } as never;
}

describe("codeDirection", () => {
    it("travels the way the family declares, and a driver no family declares has none", () => {
        expect(codeDirection({ type: "declared", look: declaredStyles[0] })).toBe("paste-back");
        expect(codeDirection({ type: "declared", look: declaredStyles[1] })).toBe("outgoing");
        expect(codeDirection({ type: "unknown", label: "removed-driver" })).toBeUndefined();
    });
});

describe("rejoinableAttempt", () => {
    it("rejoins the running sign-in of the same driver and account only", () => {
        const attempts = [
            attempt({ id: "ended", status: "failed" }),
            attempt({ id: "other-account", accountId: "acc-1" }),
            attempt({ id: "running" }),
        ];

        expect(rejoinableAttempt(attempts, "claude-code", null)?.id).toBe("running");
        expect(rejoinableAttempt(attempts, "claude-code", "acc-1")?.id).toBe("other-account");
        expect(rejoinableAttempt(attempts, "codex", null)).toBeUndefined();
        expect(isLive(attempt({ status: "complete" }))).toBe(false);
    });
});


describe("reading a challenge", () => {
    it.each([401, 403, 404, 419])("clears the hook's response after status %s", async (status) => {
        post.mockImplementationOnce(async (_url, options) => {
            options.onHttpException({ status });
            throw new Error("denied");
        });
        expect(await challengeReadFor("attempt").read()).toEqual({ status: "denied" });
        expect(request.response).toBeNull();
    });

    it("accepts an ended attempt and rejects a malformed reply", async () => {
        post.mockResolvedValueOnce({ address: null, code: null }).mockResolvedValueOnce({ code: 123 });
        expect(await challengeReadFor("attempt").read()).toEqual({
            status: "read",
            challenge: { address: null, code: null },
        });
        expect(await challengeReadFor("attempt").read()).toEqual({ status: "invalid" });
    });

    it("shows validation for a refused request and Retry for an unreachable journal", async () => {
        post.mockImplementationOnce(async (_url, options) => {
            options.onError({});

            return undefined;
        });
        expect(await challengeReadFor("attempt").read()).toEqual({ status: "validation" });

        post.mockRejectedValueOnce(new Error("offline"));
        expect(await challengeReadFor("attempt").read()).toEqual({ status: "failed" });
    });
});
