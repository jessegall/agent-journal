// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { AgentAccountChoiceData, ChatMachineData } from "@generated/types/chat";
import MachineMenu from "./MachineMenu.vue";

const account = { driver: "claude", mark: { label: "Claude" } } as AgentAccountChoiceData;
const machines: ChatMachineData[] = [
    { name: "Laptop 2", drivers: ["claude"], reason: null },
    { name: "Mac 2", drivers: [], reason: null },
    { name: "Studio", drivers: ["claude"], reason: "Offline" },
];

async function openMenu(chosen = "", hasProject = true) {
    const menu = mount(MachineMenu, {
        props: { machines, chosen, account, hasProject },
        attachTo: document.body,
        global: { stubs: { teleport: true } },
    });

    await menu.get("[data-machine-menu-trigger]").trigger("click");

    return { menu, items: menu.findAll("[data-machine-menu] [role=menuitemradio]") };
}

describe("MachineMenu", () => {
    it("lists the server and every machine, and chooses one", async () => {
        const { menu, items } = await openMenu();

        expect(items).toHaveLength(4);
        expect(items[0].attributes("aria-checked")).toBe("true");

        await items[1].trigger("click");

        expect(menu.emitted("choose")).toEqual([["Laptop 2"]]);
        menu.unmount();
    });

    it("keeps a machine that is offline in the list, with why it cannot be chosen", async () => {
        const { menu, items } = await openMenu();

        expect(items[3].attributes()).toHaveProperty("disabled");
        expect(items[3].text()).toContain("Offline");
        menu.unmount();
    });

    it("says that a machine installs the program it lacks, and lets it be chosen", async () => {
        const { menu, items } = await openMenu();

        expect(items[1].text()).toBe("Laptop 2");
        expect(items[2].text()).toContain("Claude");
        expect(items[2].attributes()).not.toHaveProperty("disabled");
        menu.unmount();
    });

    it("offers only the server without a project", async () => {
        const { menu, items } = await openMenu("", false);

        expect(items.map((item) => "disabled" in item.attributes())).toEqual([false, true, true, true]);
        menu.unmount();
    });

    it("shows the chosen machine on its button", async () => {
        const { menu } = await openMenu("Mac 2");

        expect(menu.get("[data-machine-menu-trigger]").text()).toBe("Mac 2");
        menu.unmount();
    });
});
