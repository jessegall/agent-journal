// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import TickedList from "./TickedList.vue";

it("lists every name once", () => {
    const list = mount(TickedList, { props: { names: ["site", "api"] } });

    expect(list.findAll("li").map((item) => item.text())).toEqual(["site", "api"]);
});
