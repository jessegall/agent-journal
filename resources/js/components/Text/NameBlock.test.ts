// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import NameBlock from "@components/Text/NameBlock.vue";

describe("NameBlock", () => {
    it("shows a title and optional feedback independently of the subline", () => {
        const view = mount(NameBlock, {
            props: { tight: true, mono: true },
            slots: { title: "Worker", extra: '<span role="alert">Read failed</span>' },
        });

        expect(view.get(".truncate").text()).toBe("Worker");
        expect(view.find(".font-mono").exists()).toBe(false);
        expect(view.find('[role="alert"]').exists()).toBe(true);
    });
});
