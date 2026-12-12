// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import { h } from "vue";
import TickedList from "./TickedList.vue";

it("lists every name once", () => {
    const list = mount(TickedList, { props: { names: ["site", "api"] } });

    expect(list.findAll("li").map((item) => item.text())).toEqual(["site", "api"]);
});

it("shows each name's detail from the detail slot", () => {
    const list = mount(TickedList, {
        props: { names: ["Claude Code"] },
        slots: { detail: ({ label }: { label: string }) => h("span", `${label} · signed in`) },
    });

    expect(list.find("li").text()).toContain("Claude Code · signed in");
});
