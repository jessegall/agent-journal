// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";
import type { HealthAlertItemData, HealthSummaryData } from "@/generated/types/core";

const page = reactive<{ url: string; props: Record<string, unknown> }>({ url: "/tasks", props: {} });
const router = { post: vi.fn() };
const heard: { listener: ((payload: { summary: HealthSummaryData }) => void) | null } = { listener: null };

vi.mock("@inertiajs/vue3", () => ({
    router,
    usePage: () => page,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup:
            (props, { slots, attrs }) =>
            () =>
                h("a", { ...attrs, href: props.href }, slots.default?.()),
    }),
}));

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (payload: { summary: HealthSummaryData }) => void) => {
        heard.listener = listener;
    },
}));

const { default: HealthBar } = await import("./HealthBar.vue");
const { default: HealthCounts } = await import("./HealthCounts.vue");

function alert(over: Partial<HealthAlertItemData> = {}): HealthAlertItemData {
    return {
        measure: "memory",
        title: "Memory full",
        value: "23.1 GB",
        valueOfTotal: "23.1 of 24 GB",
        cause: "Second journal",
        since: "2026-12-24T01:12:00Z",
        href: "http://localhost:3000/settings/health/memory",
        ignoreHref: "/quiet/1",
        ...over,
    };
}

function summary(over: Partial<HealthSummaryData> = {}): HealthSummaryData {
    return { alerts: [], near: [], solved: null, href: "http://localhost:3000/settings/health", hasBar: true, ...over };
}

const queue = alert({ measure: "queue", title: "Queue grows", value: "340", href: "/settings/health/queue" });
const processor = alert({ measure: "processor", title: "Processor", value: "81%", ignoreHref: null });

describe("the red bar above every page", () => {
    beforeEach(() => {
        vi.useFakeTimers({ now: new Date("2026-12-24T01:54:00Z") });
        router.post.mockClear();
        page.url = "/tasks";
        page.props = { health: summary(), updateBar: null };
    });

    it("shows nothing while all is fine, or to someone who does not own the journal", async () => {
        const bar = mount(HealthBar);

        expect(bar.text()).toBe("");

        page.props = { health: null, updateBar: null };
        await nextTick();

        expect(bar.text()).toBe("");
    });

    it("names what is wrong, how much, since when and its cause, and keeps it quiet for an hour", async () => {
        page.props = { health: summary({ alerts: [alert()] }), updateBar: null };

        const bar = mount(HealthBar);

        expect(bar.get("[data-health-bar]").attributes("role")).toBe("alert");
        expect(bar.text()).toContain("Memory full");
        expect(bar.text()).toContain("23.1 of 24 GB");
        expect(bar.text()).toContain("42 min");
        expect(bar.get("[data-health-bar-cause]").text()).toBe("Second journal");
        expect(bar.get("[data-health-show]").attributes("href")).toBe("http://localhost:3000/settings/health/memory");
        expect(bar.find("[data-health-more]").exists()).toBe(false);

        await bar.get("[data-health-ignore]").trigger("click");

        expect(router.post).toHaveBeenCalledWith("/quiet/1", {}, expect.anything());
    });

    it("stays away until the user turns it on in Settings", () => {
        page.props = { health: summary({ alerts: [alert()], hasBar: false }), updateBar: null };

        expect(mount(HealthBar).find("[data-health-bar]").exists()).toBe(false);
    });

    it("lists the other alerts and what is near its limit", async () => {
        page.props = { health: summary({ alerts: [alert(), queue], near: [processor] }), updateBar: null };

        const bar = mount(HealthBar, { attachTo: document.body });

        expect(bar.get("[data-health-more]").text()).toBe("1 more");

        await bar.get("[data-health-more]").trigger("click");

        const list = document.querySelector("[data-health-alert-list]");

        expect(list?.querySelectorAll("[data-health-alert]")).toHaveLength(3);
        expect(list?.textContent).toContain("Queue grows");
        expect(list?.querySelector("[data-health-see-all]")?.getAttribute("href")).toContain("/settings/health");
        bar.unmount();
    });

    it("leaves its buttons out on the page of its own alert", () => {
        page.url = "/settings/health/memory?from=bar";
        page.props = { health: summary({ alerts: [alert()] }), updateBar: null };

        const bar = mount(HealthBar);

        expect(bar.find("[data-health-show]").exists()).toBe(false);
        expect(bar.find("[data-health-ignore]").exists()).toBe(false);
    });

    it("makes room for an update that runs", () => {
        page.props = { health: summary({ alerts: [alert()] }), updateBar: { status: "working" } };

        expect(mount(HealthBar).find("[data-health-bar]").exists()).toBe(false);
    });

    it("follows the broadcast without a visit and says for eight seconds that the alert is solved", async () => {
        const bar = mount(HealthBar);
        const counts = mount(HealthCounts);

        heard.listener?.({ summary: summary({ alerts: [alert()], near: [processor] }) });
        await nextTick();

        expect(bar.find("[data-health-bar]").exists()).toBe(true);
        expect(counts.get("[data-health-count='over']").text()).toContain("1");
        expect(counts.find("[data-health-count='near']").exists()).toBe(true);

        const solved = {
            id: "1",
            title: "Memory full",
            startedAt: "2026-12-24T01:12:00Z",
            endedAt: "2026-12-24T01:54:00Z",
        };

        heard.listener?.({ summary: summary({ solved }) });
        await nextTick();

        expect(bar.get("[data-health-solved]").text()).toContain("Memory full · 42 min");
        expect(counts.text()).toBe("");

        vi.advanceTimersByTime(8000);
        await nextTick();

        expect(bar.find("[data-health-solved]").exists()).toBe(false);

        heard.listener?.({ summary: summary({ solved }) });
        await nextTick();

        expect(bar.find("[data-health-solved]").exists()).toBe(false);
        bar.unmount();
    });
});
