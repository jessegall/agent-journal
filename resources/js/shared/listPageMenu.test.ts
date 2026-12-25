import { expect, it } from "vitest";
import type { ListFrameData } from "@/generated/types/core";
import { listPageMenu } from "./listPageMenu";

it("gives the menu of a list the forms of the list, so an item of it can open one", () => {
    const form = { dialog: { key: "new-task" } };
    const frame = { forms: [form], menu: { key: "page", subject: "/tasks", groups: [], forms: [] } };

    expect(listPageMenu(frame as unknown as ListFrameData)?.forms).toEqual([form]);
    expect(listPageMenu({ ...frame, menu: null } as unknown as ListFrameData)).toBeNull();
});
