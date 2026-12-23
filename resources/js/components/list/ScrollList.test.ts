// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import ScrollList from "@components/list/ScrollList.vue";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    InfiniteScroll: { props: ["data"], template: "<div class='infinite' :data-prop='data'><slot /></div>" },
}));

describe("ScrollList", () => {
    it("draws the page of lines under its title, scrolling the prop it names", () => {
        const view = mount(ScrollList, {
            props: { prop: "messages", list: { title: "Messages", items: [{ text: "Hello", note: "Message 2" }] } },
        });

        expect(view.get("section h3").text()).toBe("Messages");
        expect(view.get(".infinite").attributes("data-prop")).toBe("messages");
        expect(view.get("li").text()).toBe("HelloMessage 2");
    });
});
