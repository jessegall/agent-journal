// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    useProp: () => ({ value: { value: null } }),
    useForm: (values: object) => reactive({ ...values, processing: false, post: vi.fn() }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: AgentSwitches } = await import("./AgentSwitches.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

function choice(label: string, isCurrent: boolean) {
    return { label, action: { label, href: `/switch/${label}`, method: "post", values: {} }, isCurrent };
}

function setting(title: string, isOn: boolean, lockedBy: string | null = null) {
    return { title, choices: [choice("On", isOn), choice("Off", !isOn)], isSwitch: true, lockedBy, mark: null };
}

function switchesWith(isOn: boolean, lockedBy: string | null = null, apart: ReturnType<typeof setting>[] = []) {
    const switches = {
        starting: setting("Subagents", isOn, lockedBy),
        whileStarting: [setting("Answer subagent questions", true)],
        isStarting: isOn,
        apart,
    };

    return mount(hosted(AgentSwitches), { props: { switches } });
}

it("shows the row below only while subagents are on", () => {
    const on = switchesWith(true);
    const off = switchesWith(false);

    expect(on.get("[data-fold-region] > div").attributes("inert")).toBeUndefined();
    expect(off.get("[data-fold-region] > div").attributes("inert")).toBeDefined();
    expect(off.text()).toContain("Subagents");
});

it("holds the switch off and says why when a profile forbids it", () => {
    const locked = switchesWith(false, "Off by profile");

    expect(locked.get("[data-setting-lock]").text()).toBe("Off by profile");
    expect(locked.get("button").attributes("disabled")).toBeDefined();
});

it("shows a switch that stands apart also while subagents are off", () => {
    const off = switchesWith(false, null, [setting("See journal errors", false)]);
    const region = off.get("[data-fold-region]");

    expect(off.text()).toContain("See journal errors");
    expect(region.text()).not.toContain("See journal errors");
});
