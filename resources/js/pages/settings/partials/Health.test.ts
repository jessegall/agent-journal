// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { HealthMeasureData, HealthMeasurePanelData, HealthData } from "@/generated/types/core";
import { translate } from "@/shared/translate";

const router = { post: vi.fn() };

vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: () => {} }));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup:
            (props, { slots, attrs }) =>
            () =>
                h("a", { ...attrs, href: props.href }, slots.default?.()),
    }),
}));

const { default: Health } = await import("./Health.vue");
const { default: HealthMeasurePanel } = await import("./HealthMeasurePanel.vue");

function measure(over: Partial<HealthMeasureData> = {}): HealthMeasureData {
    return {
        measure: "queue",
        name: "Queue",
        state: "fine",
        isLed: false,
        value: "3",
        limit: "100",
        isNoneAllowed: false,
        share: null,
        since: null,
        ignoredUntil: null,
        points: [null, 2, 3],
        limitPoint: 100,
        nearPoint: 75,
        href: "/settings/health/queue",
        isOpen: false,
        ...over,
    };
}

const memory = measure({
    measure: "memory",
    name: "Memory",
    state: "over",
    value: "23.1 GB",
    limit: "21.6 GB",
    isNoneAllowed: false,
    share: "8.2 GB",
    since: "2026-12-24T01:12:00Z",
    points: [13, 14, 23.1],
    limitPoint: 21.6,
    href: "/settings/health/memory",
    isOpen: true,
});

const pages = measure({ measure: "pages", name: "Pages", state: "over", isLed: true, since: "2026-12-24T01:18:00Z" });

const solved = [
    { id: "1", title: "Commands wait", startedAt: "2026-12-24T00:10:00Z", endedAt: "2026-12-24T00:28:00Z" },
];

function health(over: Partial<HealthData> = {}): HealthData {
    return {
        measuredAt: "2026-12-24T01:54:00Z",
        isWell: false,
        groups: [
            { state: "over", label: "Over limit", count: 1, measures: [memory, pages] },
            { state: "fine", label: "Fine", count: 1, measures: [measure()] },
        ],
        solved,
        ...over,
    };
}

function panel(over: Partial<HealthMeasurePanelData> = {}): HealthMeasurePanelData {
    return {
        measure: memory,
        valueOfTotal: "23.1 of 24 GB",
        top: 24,
        pointValues: ["13 GB", "14 GB", "23.1 GB"],
        sharePoints: [6, 7, 8.2],
        causes: [
            {
                name: "Second journal",
                value: "",
                facts: [{ label: "Folder", value: "/projects/copy" }],
                href: "/settings/services",
            },
            { name: "Tests", value: "1.4 GB", facts: [{ label: "Agent", value: "Nadia" }], href: null },
        ],
        lead: null,
        slowed: [{ name: "Pages", value: "4.2 s", since: "2026-12-24T01:18:00Z", href: "/settings/health/pages" }],
        ignoreHref: "/quiet/1",
        resumeHref: null,
        restart: null,
        ...over,
    };
}

const activity = { items: [] };

beforeEach(() => {
    vi.useFakeTimers({ now: new Date("2026-12-24T01:54:00Z") });
    router.post.mockClear();
});

describe("the health of the journal in the settings", () => {
    it("groups the measures by their state and names since when one is over its limit", () => {
        const view = mount(Health, { props: { healthMeasures: health(), agentActivity: activity } });
        const items = view.findAll("[data-health-measure]");

        expect(view.findAll("[data-health-group]").map((group) => group.text())).toEqual([
            expect.stringContaining("Over limit"),
            expect.stringContaining("Fine"),
        ]);

        expect(items).toHaveLength(3);
        expect(items[0].get("[data-health-value]").text()).toBe("23.1 GB");
        expect(items[0].text()).toContain(
            translate("core.frontend.pages.settings.health.journal_share", { value: "8.2 GB" }),
        );
        expect(items[0].get("[data-health-since]").text()).toContain("42 min");
        expect(items[2].get("[data-health-since]").text()).toBe("");
        expect(view.get("[data-health-solved-item]").text()).toContain("18 min");
    });

    it("opens a measure in the panel and closes the open one", () => {
        const view = mount(Health, { props: { healthMeasures: health(), agentActivity: activity } });
        const [open, closed] = view.findAll("[data-health-measure]");

        expect(open.attributes("href")).toBe("/settings/health");
        expect(closed.attributes("href")).toBe("/settings/health/queue");
    });

    it("says that all is fine and when the last alert was", () => {
        const groups: HealthData["groups"] = [{ state: "fine", label: "Fine", count: 1, measures: [measure()] }];
        const view = mount(Health, {
            props: { healthMeasures: health({ isWell: true, groups }), agentActivity: activity },
        });

        expect(view.get("[data-health-well]").text()).toContain(
            translate("core.frontend.pages.settings.health.all_fine"),
        );
        expect(view.get("[data-health-well]").text()).toContain("Last alert");
        expect(view.find("[data-health-group]").exists()).toBe(false);
    });

    it("says so when nothing was measured yet", () => {
        const healthMeasures = health({ measuredAt: null, groups: [], solved: [] });
        const view = mount(Health, { props: { healthMeasures, agentActivity: activity } });

        expect(view.text()).toContain("Not measured yet");
    });
});

describe("one measure in the panel", () => {
    it("restarts Docker only once the question is confirmed", async () => {
        const restart = { href: "/restart", projects: ["journal", "webshop"] };
        const view = mount(HealthMeasurePanel, {
            props: { healthMeasure: panel({ restart }) },
            global: { stubs: { teleport: true } },
        });

        await view.get("[data-health-restart]").trigger("click");

        expect(view.get("[data-resource-restart]").text()).toContain("journal, webshop");
        expect(router.post).not.toHaveBeenCalled();

        await view
            .findAll("button")
            .find((button) => button.text() === "Cancel")!
            .trigger("click");

        expect(view.find("[data-resource-restart]").exists()).toBe(false);
        expect(router.post).not.toHaveBeenCalled();

        await view.get("[data-health-restart]").trigger("click");
        await view.get("[data-resource-restart-confirm]").trigger("click");

        expect(router.post).toHaveBeenLastCalledWith("/restart", {}, expect.anything());
    });

    it("shows its value, its likely cause with the way there, the further causes and what is slower", () => {
        const view = mount(HealthMeasurePanel, { props: { healthMeasure: panel() } });

        expect(view.text()).toContain("23.1 of 24 GB");
        expect(view.get("[data-health-state]").text()).toContain("42 min");
        expect(view.get("[data-health-cause]").text()).toContain("Second journal");
        expect(view.get("[data-health-cause]").text()).toContain("/projects/copy");
        expect(view.get("[data-health-cause-show]").attributes("href")).toBe("/settings/services");
        expect(view.findAll("[data-health-further-cause]").map((cause) => cause.text())).toEqual([
            expect.stringContaining("Agent Nadia"),
        ]);

        expect(view.get("[data-health-related]").attributes("href")).toBe("/settings/health/pages");
        expect(view.get("[data-value-line-above]").attributes("d")).not.toBe("");
    });

    it("keeps the alert quiet for an hour, and shows a quiet one again", async () => {
        const view = mount(HealthMeasurePanel, { props: { healthMeasure: panel() } });

        await view.get("[data-health-quiet]").trigger("click");

        expect(router.post).toHaveBeenLastCalledWith("/quiet/1", {}, expect.anything());

        const quiet = measure({ ...memory, state: "ignored", ignoredUntil: "2026-12-24T02:54:00Z" });

        await view.setProps({ healthMeasure: panel({ measure: quiet, ignoreHref: null, resumeHref: "/loud/1" }) });

        expect(view.get("[data-health-state]").text()).toContain("Ignored until");
        expect(view.get("[data-health-quiet]").text()).toBe("Stop ignoring");
    });

    it("names the alert it is part of as its cause", () => {
        const lead = {
            name: "Memory full",
            value: "23.1 GB",
            since: "2026-12-24T01:12:00Z",
            href: "/settings/health/memory",
        };

        const view = mount(HealthMeasurePanel, {
            props: { healthMeasure: panel({ measure: pages, lead, slowed: [], ignoreHref: null }) },
        });

        expect(view.get("[data-health-related]").text()).toContain("Memory full");
        expect(view.find("[data-health-cause]").exists()).toBe(false);
        expect(view.findAll("[data-health-further-cause]")).toHaveLength(2);
        expect(view.find("[data-health-footer]").exists()).toBe(false);
    });

    it("shows what takes most of a measure that is fine", () => {
        const causes = [{ name: "Search", value: "2", facts: [], href: null }];
        const view = mount(HealthMeasurePanel, {
            props: { healthMeasure: panel({ measure: measure(), causes, slowed: [], ignoreHref: null }) },
        });

        expect(view.get("[data-health-state]").text()).toBe("OK");
        expect(view.text()).toContain("Top causes");
        expect(view.get("[data-health-further-cause]").text()).toContain("Search");
    });

    it("shows the value and the time under the pointer", async () => {
        const view = mount(HealthMeasurePanel, { props: { healthMeasure: panel() } });
        const chart = view.get("[data-health-chart] > div");

        vi.spyOn(chart.element, "getBoundingClientRect").mockReturnValue(new DOMRect(0, 0, 100, 100));
        await chart.trigger("pointermove", { clientX: 52 });

        expect(view.get("[data-health-point]").text()).toContain("14 GB");

        await chart.trigger("pointerleave");

        expect(view.find("[data-health-point]").exists()).toBe(false);
    });

    it("draws no chart of a measure without a value", () => {
        const view = mount(HealthMeasurePanel, {
            props: { healthMeasure: panel({ measure: { ...memory, points: [null, null] } }) },
        });

        expect(view.find("[data-health-axis]").exists()).toBe(false);
    });

    it("leaves out the hour that would touch the time at the end", () => {
        vi.setSystemTime(new Date(2026, 11, 24, 8, 49));

        const points = Array.from({ length: 73 }, () => 14);
        const view = mount(HealthMeasurePanel, {
            props: { healthMeasure: panel({ measure: { ...memory, points }, sharePoints: [] }) },
        });
        const times = view.findAll("[data-health-axis] > span").map((time) => time.text());

        expect(times).toHaveLength(3);
        expect(times.map((time) => Number.parseInt(time, 10))).toEqual([4, 6, 8]);
        expect(times.at(-1)).toContain("49");
    });
});
