// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import StatusBanner from "./StatusBanner.vue";

it("announces the title and detail and renders the offered recovery action", () => {
    const title = "Read failed";
    const detail = "The draft could not be loaded.";
    const banner = mount(StatusBanner, {
        props: { title, detail, tone: "warning" },
        slots: { actions: '<button type="button">Retry</button>' },
    });

    expect(banner.get('[role="status"]').text()).toContain(title);
    expect(banner.text()).toContain(detail);
    expect(banner.get("svg").classes()).toContain("text-tone-warn");
    expect(banner.get("button").text()).toBe("Retry");
});
