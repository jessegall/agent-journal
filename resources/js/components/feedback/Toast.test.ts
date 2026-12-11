// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Toast from "@components/feedback/Toast.vue";

describe("Toast", () => {
    it("shows its text as a status", () => {
        const view = mount(Toast, { props: { text: "Note 12 created." } });

        expect(view.get('[role="status"]').text()).toBe("Note 12 created.");
    });
});
