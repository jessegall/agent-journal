// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Toast from "@components/feedback/Toast.vue";

describe("Toast", () => {
    it("shows its text as a status, and a refusal as an alert", () => {
        const done = mount(Toast, { props: { text: "Note 12 created.", tone: "good" } });
        const refused = mount(Toast, { props: { text: "Could not copy.", tone: "danger" } });

        expect(done.get('[role="status"]').text()).toBe("Note 12 created.");
        expect(refused.find('[role="alert"]').exists()).toBe(true);
    });

    it("closes when Close is pressed and when its countdown runs out", async () => {
        const view = mount(Toast, { props: { text: "Saved.", tone: "good" } });

        await view.get("[data-toast-close]").trigger("click");
        await view.get("[data-toast-countdown]").trigger("animationend");

        expect(view.emitted("close")).toHaveLength(2);
    });
});
