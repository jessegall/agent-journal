// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import type { DialogReferenceData } from "@generated/types/core";
import { forgetPrivate } from "@shared/privateStorage";
import { rememberShare, waitingShare } from "@shared/shareReturn";

const reference = { key: "share", recordId: "artifact:01abc" } as DialogReferenceData;

describe("the way back to sharing", () => {
    afterEach(() => {
        vi.useRealTimers();
        sessionStorage.clear();
    });

    it("keeps the record and the version for ten minutes", () => {
        vi.useFakeTimers();
        rememberShare(reference, 3);

        expect(waitingShare()).toMatchObject({ type: "artifact", id: "01abc", version: 3 });

        vi.advanceTimersByTime(10 * 60_000);

        expect(waitingShare()).toBeNull();
    });

    it("takes no address and no version that is missing", () => {
        rememberShare({ ...reference, recordId: "https://elsewhere.example/" }, 1);

        expect(waitingShare()).toBeNull();

        rememberShare(reference, 0);

        expect(waitingShare()).toBeNull();
    });

    it("is forgotten at the sign-out", () => {
        rememberShare(reference, 1);
        forgetPrivate();

        expect(waitingShare()).toBeNull();
    });
});
