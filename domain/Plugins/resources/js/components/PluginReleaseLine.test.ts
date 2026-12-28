// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { PluginReleaseLineData } from "@generated/types/plugins";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell }, url: "/plugins/1" }),
    router: { visit, on: () => () => undefined, reload: () => undefined },
}));

const { default: PluginReleaseLine } = await import("./PluginReleaseLine.vue");

const RELEASE = {
    id: "r1",
    version: "1.0.0",
    status: "approved",
    since: "2026-12-28T10:00:00+00:00",
    projects: 2,
    reviewHref: null,
    revoke: {
        label: "Revoke",
        href: "/actions/RevokePluginReleaseCommand/1",
        method: "post",
        dialog: null,
        confirm: "Revoke 1.0.0?",
        confirmLine: "Off for 2 projects, permanently",
        only: [],
    },
} as unknown as PluginReleaseLineData;

it("asks in the dialog every record has before a release is revoked", async () => {
    const line = mount(hosted(PluginReleaseLine), {
        props: { release: RELEASE },
        global: { stubs: { teleport: true } },
    });

    await line.get("[data-plugin-revoke]").trigger("click");

    expect(visit).not.toHaveBeenCalled();
    expect(line.text()).toContain("Off for 2 projects, permanently");

    await line.get("[data-action-confirm]").trigger("click");

    expect(visit).toHaveBeenCalledExactlyOnceWith(RELEASE.revoke?.href, expect.objectContaining({ method: "post" }));
});
