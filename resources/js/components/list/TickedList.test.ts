// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import { h } from "vue";
import TickedList from "./TickedList.vue";

it("lists every name once", () => {
    const list = mount(TickedList, { props: { items: [{ name: "site" }, { name: "api" }] } });

    expect(list.findAll("li").map((item) => item.text())).toEqual(["site", "api"]);
});

it("shows the line a name has under it", () => {
    const list = mount(TickedList, { props: { items: [{ name: "Claude Code", line: "Claude · Connected" }] } });

    expect(list.find("li").text()).toContain("Claude · Connected");
});
