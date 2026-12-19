// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import UnreadBadge from "./UnreadBadge.vue";

describe("UnreadBadge", () => {
    it("shows the count, and nothing when every message is read", async () => {
        const view = mount(UnreadBadge, { props: { count: 3 } });

        expect(view.get("[data-unread-badge]").text()).toBe("3");

        await view.setProps({ count: 0 });

        expect(view.find("[data-unread-badge]").exists()).toBe(false);
    });
});
