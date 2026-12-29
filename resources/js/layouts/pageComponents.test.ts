// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h } from "vue";
import { MissingPageComponent, pageComponent } from "./pageComponents";

describe("pageComponent", () => {
    it("finds a component of core and one of a domain by its path", () => {
        const core = pageComponent({ owner: null, path: "pages/settings/partials/DomainSwitch" });
        const domain = pageComponent({ owner: "Chat", path: "pages/chat/Chat" });

        expect(core).toBeDefined();
        expect(domain).toBeDefined();
        expect(domain).not.toBe(core);
    });

    it("gives the same component when a page names it again", () => {
        const named = { owner: "Chat", path: "pages/chat/New" };

        expect(pageComponent(named)).toBe(pageComponent({ ...named }));
    });

    it("refuses a component its owner does not hold", () => {
        expect(() => pageComponent({ owner: "Notes", path: "pages/settings/partials/DomainSwitch" })).toThrow(
            MissingPageComponent,
        );
    });

    it("shows that it is loading until the component is there", () => {
        const named = pageComponent({ owner: null, path: "components/feedback/EmptyState" });
        const wrapper = mount(defineComponent({ render: () => h(named, { title: "Nothing" }) }));

        expect(wrapper.find("[aria-busy=true]").exists()).toBe(true);
    });
});
