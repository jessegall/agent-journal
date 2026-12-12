// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it } from "vitest";
import { defineComponent, h, nextTick, type Ref } from "vue";
import { useStoredNumber } from "./useStoredNumber";

const KEY = "panel-width";

function mountWithNumber() {
    let kept = null as Ref<number> | null;
    const Holder = defineComponent({
        setup() {
            kept = useStoredNumber(KEY, 0.6);

            return () => h("p", kept?.value);
        },
    });

    return { holder: mount(Holder), kept: () => kept! };
}

beforeEach(() => window.localStorage.clear());

it("starts with its first value, keeps a new one in the browser and finds it again", async () => {
    const { holder, kept } = mountWithNumber();
    expect(holder.text()).toBe("0.6");

    kept().value = 0.4;
    await nextTick();
    const again = mountWithNumber();
    await nextTick();

    expect(again.holder.text()).toBe("0.4");
});

it("ignores what is stored when it is no number", async () => {
    window.localStorage.setItem(KEY, "wide");
    const { holder } = mountWithNumber();
    await nextTick();

    expect(holder.text()).toBe("0.6");
});
