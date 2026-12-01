import { describe, expect, it } from "vitest";
import type { AccountListPageData } from "@library/CoreTypes";
import { markedRemoving } from "./accountRemoval";

const accounts = {
    rows: [
        { id: "account-1", state: "ready" },
        { id: "account-2", state: "ready" },
    ],
    total: 2,
    page: 1,
    lastPage: 1,
    addForm: null,
} as unknown as AccountListPageData;

describe("markedRemoving", () => {
    it("shows the account being removed at once in the account list", () => {
        expect(markedRemoving(accounts, "account-1")).toEqual({
            accounts: {
                ...accounts,
                rows: [
                    { id: "account-1", state: "removing" },
                    { id: "account-2", state: "ready" },
                ],
            },
        });
    });

    it("changes nothing on a page that lists no accounts", () => {
        expect(markedRemoving(undefined, "account-1")).toEqual({});
    });
});
