// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import NamingName from "./NamingName.vue";

it("marks a name only while another one is being made", async () => {
    const view = mount(NamingName, { props: { name: "New Chat", isNaming: true } });

    expect(view.text()).toBe("New Chat");
    expect(view.attributes("data-naming")).toBe("true");

    await view.setProps({ name: "Invoices", isNaming: false });

    expect(view.text()).toBe("Invoices");
    expect(view.attributes("data-naming")).toBeUndefined();
});
