import { expect, it, vi } from "vitest";

vi.mock("@generated/texts", () => ({
    texts: { "core.frontend.pager": "Page :page of :page_count" },
}));

import { translate } from "@shared/translate";

it("puts each value in the place of its argument, the longest name first", () => {
    expect(translate("core.frontend.pager" as never, { page: 2, page_count: 9 })).toBe("Page 2 of 9");
});
