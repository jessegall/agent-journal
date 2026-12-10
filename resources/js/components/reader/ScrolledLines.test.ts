// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ScrolledLines from "@components/reader/ScrolledLines.vue";

vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: { props: ["data"], template: "<div class='infinite' :data-prop='data'><slot /></div>" },
}));

describe("ScrolledLines", () => {
    it("draws the page of lines under its title, scrolling the prop it names", () => {
        const view = mount(ScrolledLines, {
            props: { prop: "messages", list: { title: "Messages", items: [{ text: "Hello", note: "Message 2" }] } },
        });

        expect(view.get("section h3").text()).toBe("Messages");
        expect(view.get(".infinite").attributes("data-prop")).toBe("messages");
        expect(view.get("li").text()).toBe("HelloMessage 2");
    });
});
