import { LoaderCancelled, LoaderFailed } from "@shared/loaders";
import { describe, expect, it, vi } from "vitest";
import { useLoadOnOpen } from "./useLoadOnOpen";

describe("useLoadOnOpen", () => {
    it("reads once and keeps the reply when closed and reopened during or after the read", async () => {
        const pending = Promise.withResolvers<string>();
        const read = vi.fn(() => pending.promise);
        const opened = useLoadOnOpen(read, () => "call-1");

        expect(opened.isOpen.value).toBe(false);
        expect(read).not.toHaveBeenCalled();

        const loading = opened.toggle();
        await opened.toggle();
        await opened.toggle();
        expect(opened.status.value).toBe("reading");
        expect(read).toHaveBeenCalledExactlyOnceWith("call-1");

        pending.resolve("reply");
        await loading;
        await opened.toggle();
        await opened.toggle();

        expect(opened.reply.value).toBe("reply");
        expect(opened.status.value).toBe("read");
        expect(read).toHaveBeenCalledTimes(1);
    });

    it("allows a new read on the next open after cancellation", async () => {
        const read = vi.fn<() => Promise<string>>();
        read.mockRejectedValueOnce(new LoaderCancelled()).mockResolvedValueOnce("reply");
        const opened = useLoadOnOpen(read, () => "call-1");

        await opened.toggle();
        expect(opened.status.value).toBe("unreadable");
        await opened.toggle();
        await opened.toggle();

        expect(opened.status.value).toBe("read");
        expect(opened.reply.value).toBe("reply");
    });

    it("keeps an unavailable or failed read unreadable", async () => {
        const unavailable = vi.fn(async () => null);
        const failed = vi.fn(async () => Promise.reject(new LoaderFailed(500)));
        const unavailableCall = useLoadOnOpen(unavailable, () => "call-1");
        const failedCall = useLoadOnOpen(failed, () => "call-2");

        for (const opened of [unavailableCall, failedCall]) {
            await opened.toggle();
            await opened.toggle();
            await opened.toggle();
            expect(opened.status.value).toBe("unreadable");
            expect(opened.reply.value).toBeNull();
        }

        expect(unavailable).toHaveBeenCalledTimes(1);
        expect(failed).toHaveBeenCalledTimes(1);
    });
});
