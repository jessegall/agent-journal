// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import PageHeader from "./PageHeader.vue";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

it("shows the title, how many there are and the buttons on one line", () => {
    const header = mount(PageHeader, {
        props: { title: "Script", count: 3 },
        slots: { actions: "<button data-save>Save</button>" },
    });

    expect(header.get("header h1").text()).toBe("Script");
    expect(header.get("header").text()).toContain("3");
    expect(header.get("header [data-save]").text()).toBe("Save");
});
