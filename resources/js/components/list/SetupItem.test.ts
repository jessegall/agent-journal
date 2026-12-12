// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { router } from "@inertiajs/vue3";
import { expect, it, vi } from "vitest";
import SetupItem from "./SetupItem.vue";
import type { SetupListItemData } from "@generated/types/core";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<object>()),
    router: { visit: vi.fn(), post: vi.fn() },
}));

const item: SetupListItemData = {
    key: "welcome",
    label: "Welcome setup",
    line: "In progress · step 2 of 4",
    href: "/setup/connect",
    icon: "settings",
    mark: "busy",
    markLabel: "In progress",
    hasActions: false,
    actions: [
        { label: "Continue", href: "/setup/connect", change: null },
        { label: "Restart", href: "/setups/welcome", change: "restart" },
    ],
};

it("visits a stage and posts a change", async () => {
    const row = mount(SetupItem, { props: { item } });
    const buttons = row.find("[data-setup-actions]").findAll("button");

    await buttons[0]!.trigger("click");
    await buttons[1]!.trigger("click");

    expect(router.visit).toHaveBeenCalledWith("/setup/connect");
    expect(router.post).toHaveBeenCalledWith("/setups/welcome", { change: "restart" });
});
