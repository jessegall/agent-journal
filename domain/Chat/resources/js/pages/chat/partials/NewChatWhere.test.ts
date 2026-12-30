// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import NewChatWhere from "./NewChatWhere.vue";

describe("NewChatWhere", () => {
    it("asks for your terminal or somewhere else", async () => {
        const where = mount(NewChatWhere, {
            props: { terminals: [], card: { label: "This server", line: "In Docker" } },
        });

        await where.get("[data-where-elsewhere]").trigger("click");
        await where.get("[data-where-terminal]").trigger("click");

        expect(where.emitted("elsewhere")).toHaveLength(1);
        expect(where.emitted("terminal")).toHaveLength(1);
    });
});
