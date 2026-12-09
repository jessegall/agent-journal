// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import { downloadText } from "@shared/downloadText";

afterEach(() => vi.restoreAllMocks());

describe("downloadText", () => {
    it("clicks a link to the text as a file of the name and lets the address go", () => {
        const create = vi.spyOn(URL, "createObjectURL").mockReturnValue("blob:codes");
        const revoke = vi.spyOn(URL, "revokeObjectURL").mockImplementation(() => undefined);
        const click = vi.spyOn(HTMLAnchorElement.prototype, "click").mockImplementation(() => undefined);

        downloadText("4k7q-9xbm", "codes.txt");

        expect(create).toHaveBeenCalledWith(expect.any(Blob));
        expect(click).toHaveBeenCalledOnce();
        expect(revoke).toHaveBeenCalledWith("blob:codes");
    });
});
