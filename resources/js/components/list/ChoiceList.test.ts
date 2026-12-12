// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ChoiceList from "./ChoiceList.vue";

it("lists each choice and gives the key of the one chosen", async () => {
    const list = mount(ChoiceList, {
        props: {
            choices: [
                { key: "octo/site", title: "octo/site", line: "Updated yesterday" },
                { key: "octo/notes", title: "octo/notes", line: "Private · updated 3 days ago" },
            ],
        },
    });

    await list.findAll("[data-choice]")[1]!.trigger("click");

    expect(list.findAll("[data-choice]").map((choice) => choice.text())).toEqual([
        "octo/siteUpdated yesterday",
        "octo/notesPrivate · updated 3 days ago",
    ]);
    expect(list.emitted("choose")).toEqual([["octo/notes"]]);
});
