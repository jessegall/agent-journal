// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    usePage: () => ({ props: {} }),
}));

const { default: FolderChoice } = await import("./FolderChoice.vue");

it("says which folder is shown and leads to the other one", async () => {
    const copy = { label: "Copy of Ada", address: "/chats/1/code", isShown: true };
    const project = { label: "Atlas", address: "/chats/1/code?folder=project", isShown: false };
    const view = mount(FolderChoice, { props: { shown: copy, folders: [copy, project] }, attachTo: document.body });

    expect(view.get("h1").text()).toBe("Copy of Ada");

    await view.get("button").trigger("click");

    const addresses = [...document.querySelectorAll("a")].map((link) => link.getAttribute("href"));

    expect(addresses).toEqual([copy.address, project.address]);
    view.unmount();
});
