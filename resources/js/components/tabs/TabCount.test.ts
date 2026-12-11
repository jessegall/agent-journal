// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TabCount from "@components/tabs/TabCount.vue";

describe("TabCount", () => {
    it("can show an explicit zero and suppress an unread zero", async () => {
        const view = mount(TabCount, { props: { count: 0 } });

        expect(view.text()).toBe("0");
        await view.setProps({ hideZero: true });
        expect(view.find("span").exists()).toBe(false);
        await view.setProps({ count: 4 });
        expect(view.text()).toBe("4");
    });

    it("draws an unread count as a red alert badge", () => {
        const view = mount(TabCount, { props: { count: 3, alert: true } });

        expect(view.get("span").attributes("data-tab-count")).toBe("alert");
        expect(view.get("span").classes()).toContain("bg-danger");
    });
});
