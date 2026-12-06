// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ServiceLogPanel from "./ServiceLogPanel.vue";

it("shows a named log with unavailable status while the service is unreported", () => {
    const panel = mount(ServiceLogPanel, {
        props: { name: "updater", group: "engine", log: null, failed: false, isReported: true, isUpdating: false },
    });

    expect(panel.get('[aria-label="Log for updater"]').text()).toContain("Status unavailable");
    panel.unmount();
});
