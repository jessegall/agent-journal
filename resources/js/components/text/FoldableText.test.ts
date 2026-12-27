// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, expect, it, vi } from "vitest";
import FoldableText from "./FoldableText.vue";

afterEach(() => vi.restoreAllMocks());

it("opens and folds a long text, and keeps short text whole", async () => {
    vi.spyOn(HTMLElement.prototype, "clientWidth", "get").mockReturnValue(200);
    vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(40);
    const height = vi.spyOn(HTMLElement.prototype, "scrollHeight", "get").mockReturnValue(120);

    const view = mount(FoldableText, {
        props: { text: "Words", look: "plain" },
        slots: { default: "Words", label: "More" },
    });
    await nextTick();
    const toggle = view.get("button");

    expect(view.get(".line-clamp-3").text()).toBe("Words");
    expect(toggle.attributes("aria-expanded")).toBe("false");
    await toggle.trigger("click");
    expect(view.find(".line-clamp-3").exists()).toBe(false);
    expect(toggle.attributes("aria-expanded")).toBe("true");

    height.mockReturnValue(40);
    await view.setProps({ text: "Short" });
    expect(view.find("button").exists()).toBe(false);
});
