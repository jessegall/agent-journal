// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import { useViewOption } from "./useViewOption";

const CHOICES = [
    { value: "cards", label: "Cards" },
    { value: "flush", label: "Flush" },
] as const;

function mountWithOption() {
    let made = null as ReturnType<typeof useViewOption<"cards" | "flush">> | null;
    const Holder = defineComponent({
        setup() {
            made = useViewOption("panel-look", "Show as", CHOICES);

            return () => h("p", made?.option.value.chosen);
        },
    });

    return { holder: mount(Holder), option: () => made!.option.value };
}

beforeEach(() => window.localStorage.clear());

it("offers its choices, keeps the chosen one and ignores one it does not offer", async () => {
    const { holder, option } = mountWithOption();
    expect(option().choices).toEqual(CHOICES);

    option().choose("flush");
    await nextTick();
    expect(holder.text()).toBe("flush");
    expect(window.localStorage.getItem("panel-look")).toBe("flush");

    option().choose("table");
    await nextTick();
    expect(holder.text()).toBe("flush");
});
