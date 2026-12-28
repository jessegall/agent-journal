// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ProjectPluginReleaseData } from "@generated/types/plugins";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell }, url: "/plugins/1/projects/1" }),
    router: { visit, on: () => () => undefined, reload: () => undefined },
}));

const { default: PluginProjectRelease } = await import("./PluginProjectRelease.vue");

const RELEASE = {
    version: "2.0.0",
    previous: "1.0.0",
    update: null,
    restore: {
        label: "Restore",
        href: "/actions/RestoreProjectPluginCommand/1",
        method: "post",
        dialog: null,
        confirm: "Restore 1.0.0?",
        confirmLine: "Settings go back too",
        only: [],
    },
} as unknown as ProjectPluginReleaseData;

function drawn(release: ProjectPluginReleaseData) {
    return mount(hosted(PluginProjectRelease), {
        props: { release, isOn: true },
        global: { stubs: { teleport: true } },
    });
}

it("asks in the dialog every record has before the earlier release comes back", async () => {
    const section = drawn(RELEASE);

    await section.get("[data-plugin-restore]").trigger("click");

    expect(visit).not.toHaveBeenCalled();
    expect(section.text()).toContain("Settings go back too");

    await section.get("[data-action-confirm]").trigger("click");

    expect(visit).toHaveBeenCalledExactlyOnceWith(RELEASE.restore?.href, expect.objectContaining({ method: "post" }));
});

it("offers no way back without an earlier release", () => {
    const section = drawn({ ...RELEASE, previous: null, restore: null });

    expect(section.find("[data-plugin-restore]").exists()).toBe(false);
});
