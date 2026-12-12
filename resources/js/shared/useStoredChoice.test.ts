// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import { useStoredChoice } from "./useStoredChoice";

const KEY = "panel-view";

function mountWithChoice() {
    let choice = null as ReturnType<typeof useStoredChoice<"cards" | "flush">> | null;
    const Holder = defineComponent({
        setup() {
            choice = useStoredChoice(KEY, ["cards", "flush"] as const);

            return () => h("p", choice?.value);
        },
    });
    const holder = mount(Holder);

    return { holder, choice: () => choice! };
}

beforeEach(() => window.localStorage.clear());

it("starts on the first choice and keeps a new choice in the browser", async () => {
    const { holder, choice } = mountWithChoice();

    expect(holder.text()).toBe("cards");

    choice().value = "flush";
    await nextTick();

    expect(window.localStorage.getItem(KEY)).toBe("flush");
});

it("reads the stored choice once mounted, and ignores one that is not among the choices", async () => {
    window.localStorage.setItem(KEY, "flush");
    const kept = mountWithChoice();
    await nextTick();

    expect(kept.holder.text()).toBe("flush");

    window.localStorage.setItem(KEY, "table");
    const unknown = mountWithChoice();
    await nextTick();

    expect(unknown.holder.text()).toBe("cards");
});
