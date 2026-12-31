// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { CustomToolData, ImageTestData } from "@generated/types/toolkits";
import CustomToolForm from "./CustomToolForm.vue";

const post = vi.fn<(href: string, values: Record<string, unknown>) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        post: (href: string, values: Record<string, unknown>, visit: { onFinish: () => void }) => {
            post(href, values);
            visit.onFinish();
        },
    },
}));

const draft: CustomToolData = { name: "kubectx", lines: "RUN apt-get install -y kubectx", check: "kubectx --help" };

function running(toolkit: string): ImageTestData {
    return { toolkit, state: { label: "Test build…", tone: "busy", href: null }, isRunning: true, output: null };
}

function failed(toolkit: string): ImageTestData {
    const output = "E: Unable to locate package kubectx";

    return { toolkit, state: { label: "Test failed", tone: "danger", href: null }, isRunning: false, output };
}

beforeEach(() => post.mockClear());

it("tests a new tool, then saves and tests the toolkit its first test made", async () => {
    const wrapper = mount(CustomToolForm, {
        props: { draft, saveHref: "/save", testHref: "/test", test: failed("older-toolkit") },
    });

    expect(wrapper.find("[data-custom-tool-test]").exists()).toBe(false);

    await wrapper.get("[data-custom-tool-run-test]").trigger("click");

    expect(post).toHaveBeenLastCalledWith("/test", { ...draft, toolkit: undefined });

    await wrapper.setProps({ test: failed("kubectx-toolkit") });

    expect(wrapper.get("[data-custom-tool-test]").text()).toContain("E: Unable to locate package kubectx");

    await wrapper.get("form").trigger("submit");

    expect(post).toHaveBeenLastCalledWith("/save", { ...draft, toolkit: "kubectx-toolkit" });
});

it("edits the custom tool its draft names and shows only that tool's test", async () => {
    const edited = { ...draft, toolkit: "kubectx-toolkit" };
    const wrapper = mount(CustomToolForm, {
        props: { draft: edited, saveHref: "/save", testHref: "/test", test: running("kubectx-toolkit") },
    });

    expect(wrapper.get("[data-custom-tool-test]").text()).toContain("Test build…");

    await wrapper.setProps({ test: running("other-toolkit") });

    expect(wrapper.find("[data-custom-tool-test]").exists()).toBe(false);

    await wrapper.get("form").trigger("submit");

    expect(post).toHaveBeenLastCalledWith("/save", edited);
});
