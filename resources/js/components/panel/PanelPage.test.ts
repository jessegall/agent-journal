// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PanelPage from "./PanelPage.vue";

function draw(state: { isLoading?: boolean; isRefreshing?: boolean }) {
    return mount(PanelPage, { props: state, slots: { default: "Ada, Bo" } });
}

it("shows a spinner in place of content that never came yet", () => {
    const page = draw({ isLoading: true });

    expect(page.find("[data-panel-loading]").exists()).toBe(true);
    expect(page.text()).not.toContain("Ada");
});

it("keeps its content under a thin bar while that loads again", async () => {
    const page = draw({ isRefreshing: true });

    expect(page.text()).toContain("Ada, Bo");
    expect(page.find("[data-loading-bar]").exists()).toBe(true);

    await page.setProps({ isRefreshing: false });

    expect(page.find("[data-loading-bar]").exists()).toBe(false);
});
