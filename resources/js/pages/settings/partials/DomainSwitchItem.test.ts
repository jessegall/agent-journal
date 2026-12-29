// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent } from "vue";
import type { DomainSwitchData } from "@/generated/types/core";

const visit = vi.fn();
let holdVisits = false;
let answerVisit: () => void = () => undefined;

vi.mock("@inertiajs/vue3", () => ({
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {}, url: "/" }),
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        visit: (href: string, options: { onFinish?: (visit: object) => void }) => {
            visit(href, options);
            answerVisit = () => options.onFinish?.({});

            if (!holdVisits) answerVisit();
        },
        on: () => () => undefined,
    },
}));

const { default: PageActionHost } = await import("@components/dialog/PageActionHost.vue");
const { default: DomainSwitchItem } = await import("./DomainSwitchItem.vue");

const domainSwitch: DomainSwitchData = {
    label: "Reminders",
    line: "The reminders stop.",
    stoppingLines: ["2 agents work for your teams, and your sign-off rules stop"],
    isCore: false,
    isOn: true,
    alwaysOnLabel: "Always on",
    confirmTitle: "Switch reminders off?",
    confirmLabel: "Switch off",
    cancelLabel: "Cancel",
    action: {
        label: "Switch off",
        icon: null,
        href: "/settings/domains/reminders/off",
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
        adds: null,
        key: null,
    },
} as unknown as DomainSwitchData;

const Page = defineComponent({
    components: { PageActionHost, DomainSwitchItem },
    setup: () => ({ domainSwitch }),
    template: '<PageActionHost><DomainSwitchItem :domain-switch="domainSwitch" /></PageActionHost>',
});

const dialogOpen = () => document.querySelector('[role="alertdialog"]') !== null;
const busy = () => document.querySelector("[data-domain-switch-confirm]")?.getAttribute("aria-busy");

/** Switches the domain off and asks it to be confirmed: the switch is on, so the first press opens the question. */
async function askToSwitchOff(): Promise<void> {
    document.querySelector<HTMLElement>('[role="switch"]')?.click();
    await flushPromises();
}

describe("DomainSwitchItem", () => {
    beforeEach(() => {
        visit.mockClear();
        holdVisits = false;
        document.body.innerHTML = "";
    });

    it("keeps the confirmation open with its button spinning while the switch-off is sent, then closes it", async () => {
        holdVisits = true;
        mount(Page, { attachTo: document.body });
        await askToSwitchOff();

        document.querySelector<HTMLElement>("[data-domain-switch-confirm]")?.click();
        await flushPromises();

        expect(visit).toHaveBeenCalledWith("/settings/domains/reminders/off", expect.anything());
        expect(dialogOpen()).toBe(true);
        expect(busy()).toBe("true");

        answerVisit();
        await flushPromises();

        expect(dialogOpen()).toBe(false);
    });

    it("says what stops for good above the button that switches off", async () => {
        mount(Page, { attachTo: document.body });
        await askToSwitchOff();

        expect(document.querySelector("[data-domain-stopping]")?.textContent).toContain(
            "2 agents work for your teams, and your sign-off rules stop",
        );
    });

    it("does nothing when Cancel is pressed while the switch-off is sent", async () => {
        holdVisits = true;
        mount(Page, { attachTo: document.body });
        await askToSwitchOff();
        document.querySelector<HTMLElement>("[data-domain-switch-confirm]")?.click();
        await flushPromises();

        document.querySelector<HTMLElement>("[data-domain-switch-cancel]")?.click();
        await flushPromises();

        expect(dialogOpen()).toBe(true);
    });
});
