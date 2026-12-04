// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PageHeader from "./PageHeader.vue";

it("keeps the title, detail, and actions together in the header", () => {
    const header = mount(PageHeader, {
        props: { title: "Script" },
        slots: { detail: '<span data-revision>Revision 2</span>', actions: "<button>Save</button>" },
    });

    expect(header.get("header h1").text()).toBe("Script");
    expect(header.find("header [data-revision]").exists()).toBe(true);
    expect(header.get("header button").text()).toBe("Save");
});
