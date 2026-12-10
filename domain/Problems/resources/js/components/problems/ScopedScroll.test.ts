// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";

const InfiniteScroll = defineComponent({
    name: "InfiniteScroll",
    props: ["data", "params", "onlyNext", "preserveUrl", "manual"],
    setup: (_, { slots }) => () => h("div", [slots.default?.(), slots.next?.({ fetch: () => undefined, hasMore: true })]),
});

vi.mock("@inertiajs/vue3", () => ({ InfiniteScroll }));

const { default: ScopedScroll } = await import("./ScopedScroll.vue");

describe("a scoped scroll", () => {
    it("sends its partition as the data of every continuation, next only, without changing the address", () => {
        const params = { historySection: "fixed", historyOlder: true, historyZone: "UTC", historyDay: "2026-12-10" };
        const view = mount(ScopedScroll, { props: { data: "problemHistory", params } });
        const scroll = view.getComponent(InfiniteScroll);

        expect(scroll.props("data")).toBe("problemHistory");
        expect(scroll.props("params")).toEqual({ data: params });
        expect(scroll.props("onlyNext")).not.toBe(undefined);
        expect(scroll.props("preserveUrl")).not.toBe(undefined);
    });

    it("hands its slots and attributes to the scroll", () => {
        const view = mount(ScopedScroll, {
            props: { data: "problemConsole", params: { problemSeverity: "error" } },
            attrs: { manual: true },
            slots: { default: "<p data-row>row</p>", next: "<button data-more>More</button>" },
        });

        expect(view.find("[data-row]").exists()).toBe(true);
        expect(view.find("[data-more]").exists()).toBe(true);
        expect(view.getComponent(InfiniteScroll).props("manual")).toBe(true);
    });
});
