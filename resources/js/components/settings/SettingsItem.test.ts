// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import { defineComponent, h } from "vue";
import { provideSearchedWords } from "@/composables/searchedWords";
import SettingsItem from "./SettingsItem.vue";

it("marks the words searched for in its title and hint", () => {
    const Search = defineComponent(() => {
        provideSearchedWords(() => "steps");

        return () => h(SettingsItem, { title: "Steps before", line: "How many steps" });
    });

    expect(
        mount(Search)
            .findAll("[data-highlight]")
            .map((hit) => hit.text()),
    ).toEqual(["Steps", "steps"]);
});

it("opens by a press on its name, and says why it cannot", async () => {
    const item = mount(SettingsItem, { props: { title: "Uninstall", isButton: true } });

    await item.get("button").trigger("click");

    expect(item.emitted("press")).toHaveLength(1);

    await item.setProps({ disabledReason: "Installing" });

    expect(item.get("button").attributes()).toMatchObject({ disabled: "", title: "Installing" });
});
