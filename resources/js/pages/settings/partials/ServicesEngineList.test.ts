// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { EngineServiceItemData, ServicesLabelsData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ServicesEngineList } = await import("./ServicesEngineList.vue");

const labels: ServicesLabelsData = {
    engineTab: "Engine",
    agentsTab: "Agent containers",
    service: "Service",
    status: "Status",
    health: "Health",
    since: "Since",
    restarts: "Restarts",
    cpu: "CPU",
    memory: "Memory",
    container: "Container",
    purpose: "Purpose",
    reported: "Reported",
    noAgentsTitle: "No agent containers",
    noAgentsText: "None run now.",
    copyLog: "Copy log",
    emptyLog: "No lines yet.",
};

const app: EngineServiceItemData = {
    container: "journal-app-1",
    name: "app",
    role: "Web app",
    isRunning: true,
    statusLabel: "Running",
    health: "healthy",
    startedAt: "2026-12-17T06:38:20Z",
    restarts: 0,
    cpu: "4.39%",
    memory: "339.1MiB",
    logHref: "/settings/services/journal-app-1",
};

function headingsOf(chosen: string | null): string[] {
    const list = mount(ServicesEngineList, { props: { items: [app], labels, chosen } });

    return list.findAll("th").map((heading) => heading.text());
}

describe("ServicesEngineList", () => {
    it("shows every column, and only the first three while a service's log is open beside it", () => {
        expect(headingsOf(null)).toEqual(["Service", "Status", "Health", "Since", "CPU", "Memory", "Restarts"]);
        expect(headingsOf("journal-app-1")).toEqual(["Service", "Status", "Health"]);
    });

    it("shows a service that runs apart from one that does not, whatever its state is called", () => {
        const toneOf = (isRunning: boolean): string => {
            const item = { ...app, isRunning, statusLabel: "Resting" };
            const list = mount(ServicesEngineList, { props: { items: [item], labels, chosen: null } });

            return list.getComponent(StateBadge).props("tone");
        };

        expect(toneOf(true)).toBe("good");
        expect(toneOf(false)).toBe("danger");
    });
});
