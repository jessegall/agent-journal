// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { ref, shallowRef } from "vue";

const state = {
    summary: ref<Record<string, unknown> | undefined>(),
    console: shallowRef<Record<string, unknown> | undefined>(),
    history: shallowRef(),
    candidates: shallowRef(),
    opened: ref(true),
    picking: shallowRef(),
    notice: ref(""),
    pulse: ref(""),
    ping: ref(false),
    error: ref(""),
    busy: ref(false),
    conversationUrl: ref(""),
    historyView: ref(),
    show: vi.fn(),
    hide: vi.fn(),
    read: vi.fn(),
    readHistory: vi.fn(),
    pick: vi.fn(),
    closePicker: vi.fn(),
    readPicker: vi.fn(),
    act: vi.fn(),
    setAuto: vi.fn(),
    ask: vi.fn(),
};

vi.mock("./useProblems", () => ({ useProblems: () => state }));
vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

const { default: ProblemConsole } = await import("./ProblemConsole.vue");

function problem(id: string, severity: string) {
    return {
        id,
        version: 1,
        severity,
        status: "open",
        source: "Installation · web",
        since: "2026-11-28T15:00:00Z",
        title: `Problem ${id}`,
        reason: "It stopped.",
        advice: "Read its log.",
        command: null,
        remedy: null,
        unavailableReason: null,
        repairFailure: null,
        closedAt: null,
        closedReason: null,
        recipient: null,
        conversationUrl: null,
        hostsUrl: null,
        hasHelp: true,
        isRecipientRead: false,
        repairAction: null,
        repairTrigger: null,
        repairResult: null,
    };
}

function openConsole(rows: ReturnType<typeof problem>[], extra: Record<string, unknown> = {}) {
    state.summary.value = {
        errors: 3,
        warnings: 1,
        fixable: 2,
        fixing: 0,
        cleared: 1,
        fixed: 0,
        ignored: 0,
        isAutoFixed: true,
        ruleCount: 0,
        fixingLabel: null,
        ownerId: "owner",
        ...extra,
    };
    state.console.value = {
        section: "open",
        severity: null,
        rows,
        previous: null,
        next: null,
        readKey: "r",
    };

    return mount(ProblemConsole, { attachTo: document.body });
}

afterEach(() => {
    document.body.innerHTML = "";
    vi.clearAllMocks();
});

describe("the Problems console", () => {
    it("shows the filters above three open problems and Fix all for what can be fixed", async () => {
        const view = openConsole([
            problem("a", "error"),
            problem("b", "error"),
            problem("c", "error"),
            problem("d", "warning"),
        ]);
        await view.vm.$nextTick();

        expect(document.body.textContent).toContain("All 4");
        expect(document.body.textContent).toContain("Errors 3");
        expect(document.body.textContent).toContain("Fix all 2");
    });

    it("moves between rows with Up and Down", async () => {
        const view = openConsole([problem("a", "error"), problem("b", "warning")]);
        await view.vm.$nextTick();
        const rows = [...document.body.querySelectorAll<HTMLElement>("[data-problem-row]")];
        rows[0].focus();

        rows[0].dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowDown", bubbles: true }));

        expect(document.activeElement).toBe(rows[1]);
    });

    it("lists the collapsed groups and opens one on request", async () => {
        const view = openConsole([problem("a", "error")]);
        await view.vm.$nextTick();

        (document.body.querySelector('[data-problem-group="cleared"]') as HTMLElement).click();

        expect(state.readHistory).toHaveBeenCalledWith({ section: "cleared" });
        expect(document.body.querySelector('[data-problem-group="ignored"]')).toBeNull();
    });

    it("says which severity has no rows", async () => {
        state.summary.value = undefined;
        const view = openConsole([], { errors: 3, warnings: 1 });
        state.console.value = {
            section: "open",
            severity: "warning",
            rows: [],
            previous: null,
            next: null,
            readKey: "r",
        };
        await view.vm.$nextTick();

        expect(document.body.textContent).toContain("No warnings");
    });
});
