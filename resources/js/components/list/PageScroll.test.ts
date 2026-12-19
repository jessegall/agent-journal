// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { provideDialogBackdrop } from "@shared/dialogPage";

vi.mock("@inertiajs/vue3", () => ({
    InfiniteScroll: { props: ["data"], template: "<section data-reading :data-prop='data'><slot /></section>" },
}));

const { default: PageScroll } = await import("./PageScroll.vue");

/** The list on a page, or on a page kept behind a dialog. */
function draw(isBehindDialog: boolean) {
    const Page = defineComponent({
        setup: () => {
            if (isBehindDialog) provideDialogBackdrop();

            return () => h(PageScroll, { data: "entries", class: "flex" }, () => "The first entry");
        },
    });

    return mount(Page);
}

it("reads the next part of its list on the page that sends it", () => {
    expect(draw(false).get("[data-reading]").attributes("data-prop")).toBe("entries");
});

it("only shows what was read while its page stands behind a dialog", () => {
    const list = draw(true);

    expect(list.find("[data-reading]").exists()).toBe(false);
    expect(list.text()).toBe("The first entry");
    expect(list.classes()).toContain("flex");
});
