// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { PageActionData, SystemData, VersionData } from "@/generated/types/core";
import { hosted } from "@shared/testing/pageActionHost";

const reload = vi.fn<(options: { only: string[] }) => void>();
const page = reactive<{ props: { system?: SystemData } }>({ props: {} });

const poll = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => page,
    usePoll: (...options: unknown[]) => poll(options),
    router: { reload: (options: { only: string[] }) => reload(options), on: () => () => undefined },
}));

const { default: VersionSummary } = await import("./VersionSummary.vue");

const updateNow: PageActionData = {
    label: "Update now",
    icon: null,
    href: "/settings/updates/request",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    key: "update",
};

const version: VersionData = {
    fields: [],
    updateAction: updateNow,
    logDialog: { openLabel: "Show log", title: "Log", readingText: "Loading", closeLabel: "Close" },
};

/** The version summary as the System section shows it. */
function mounted(updateLog?: string, shown: VersionData = version) {
    return mount(hosted(VersionSummary), { props: { version: shown, updateLog }, attachTo: document.body });
}

/** The button of Update now. */
function updateButton(view: ReturnType<typeof mounted>) {
    return view.findAll("button").find((button) => button.text().includes(updateNow.label));
}

describe("VersionSummary", () => {
    it("waits on Update now while an update works and frees it once the update ends", async () => {
        page.props.system = { version: "1111111", isUpdating: true };

        const view = mounted();

        expect(updateButton(view)?.attributes("aria-busy")).toBe("true");

        page.props.system = { version: "2222222", isUpdating: false };
        await nextTick();

        expect(updateButton(view)?.attributes("aria-busy")).toBeUndefined();
        view.unmount();
    });

    it("turns Update now off with the reason while the newest version runs", () => {
        page.props.system = { version: "1111111", isUpdating: false };

        const reason = "You have the newest version";
        const view = mounted(undefined, { ...version, updateAction: { ...updateNow, disabledReason: reason } });

        expect(updateButton(view)?.attributes()).toMatchObject({ disabled: "", title: reason });
        view.unmount();
    });

    it("keeps the log out of the section and reads it when Show log opens its dialog", async () => {
        reload.mockClear();

        const view = mounted("Building the new images");

        expect(document.body.querySelector("[data-update-log]")).toBeNull();
        expect(reload).not.toHaveBeenCalled();

        await view.get("[data-version-log-open]").trigger("click");

        expect(reload.mock.calls.at(-1)?.[0].only).toEqual(["updateLog"]);
        expect(poll.mock.calls.at(-1)?.[0][1]).toEqual({ only: ["updateLog"] });
        view.unmount();
    });
});
