// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import type { MenuReplyData, PageActionData, PanelItemSettingData, ReaderSettingData } from "@/generated/types/core";

interface Reload {
    data: { menuTarget: string; menuOpening: string };
    onFinish: () => void;
}

const { choose, reload } = vi.hoisted(() => ({ choose: vi.fn(), reload: vi.fn<(options: Reload) => void>() }));
const props = reactive<{ menuReply?: MenuReplyData }>({});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props }),
    router: { reload, on: () => () => undefined },
    Link: { template: "<a><slot /></a>" },
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const { default: PanelItemSetting } = await import("./PanelItemSetting.vue");
const { rememberAsked } = await import("@shared/askedActions");

const SETTING: PanelItemSettingData = {
    title: "Priority",
    mark: "priority",
    label: "High",
    level: 30,
    menu: { mark: "records.priority/one" },
};

const VALUES: ReaderSettingData = {
    title: "Priority",
    mark: "priority",
    lockedBy: null,
    isSwitch: false,
    choices: ["High", "Low"].map((label, index) => ({
        label,
        action: { label, href: `/set/${label}`, method: "post" } as PageActionData,
        isCurrent: index === 0,
        level: index === 0 ? 30 : 10,
        line: null,
    })),
};

function draw() {
    return mount(PanelItemSetting, {
        props: { setting: SETTING, size: "normal", subject: "Fix the bell" },
        attachTo: document.body,
    });
}

async function answer(setting?: ReaderSettingData): Promise<void> {
    const { data, onFinish } = reload.mock.lastCall![0];
    const menu = setting ? { key: "records.priority", subject: "one", groups: [], forms: [], setting } : null;

    props.menuReply = { opening: data.menuOpening, key: "records.priority", subject: "one", status: "ready", menu };
    onFinish();
    await flushPromises();
}

beforeEach(() => {
    document.body.innerHTML = "";
    reload.mockReset();
    choose.mockReset();
});

it("shows the value it has, and reads the others once its menu opens", async () => {
    const view = draw();
    const button = view.get("button");

    expect(button.attributes("aria-label")).toBe("Priority of Fix the bell: High");
    expect(view.get("[data-level-mark]").attributes("data-level-mark")).toBe("30");
    expect(reload).not.toHaveBeenCalled();

    await button.trigger("click");
    expect(reload.mock.lastCall![0].data.menuTarget).toBe("records.priority/one");

    await answer(VALUES);
    const items = view.findAll('[role="menuitemradio"]');
    expect(items.map((item) => item.attributes("aria-checked"))).toEqual(["true", "false"]);

    await items[1].trigger("click");
    expect(choose).toHaveBeenCalledWith(VALUES.choices[1].action, undefined, "Priority");

    const { onFinish } = rememberAsked(VALUES.choices[1].action);
    await flushPromises();
    expect(view.get("[data-level-mark]").attributes("data-level-mark")).toBe("10");
    onFinish?.({} as never);

    await button.trigger("click");
    expect(reload).toHaveBeenCalledTimes(1);
});

it("reads the values again when that failed", async () => {
    const view = draw();

    await view.get("button").trigger("click");
    await answer();
    expect(view.find("[data-menu-notice]").exists()).toBe(true);

    await view.get("button").trigger("click");
    await view.get("button").trigger("click");
    expect(reload).toHaveBeenCalledTimes(2);

    await answer(VALUES);
    expect(view.findAll('[role="menuitemradio"]')).toHaveLength(2);
});
