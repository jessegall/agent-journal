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
});
