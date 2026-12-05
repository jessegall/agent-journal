// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { ref, shallowRef } from "vue";

const state = {
    summary: ref<Record<string, unknown> | undefined>(),
    tabProblems: shallowRef<{ message: string; source: string }[]>([]),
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
        unavailableReason: null,
        closedAt: null,
        closedReason: null,
        recipient: null,
        conversationUrl: null,
        hasHelp: true,
        isRecipientRead: false,
        repairResult: null,
    };
}

function openConsole(rows: ReturnType<typeof problem>[], extra: Record<string, unknown> = {}) {
    state.summary.value = {
        errors: 3,
        warnings: 1,
        cleared: 1,
        fixed: 0,
        ignored: 0,
        ownerId: "owner",
        ...extra,
    };
    state.console.value = {
        section: "open",
        severity: null,
        items: rows,
        previous: null,
        next: null,
        readKey: "r",
    };

    return mount(ProblemConsole, { attachTo: document.body });
}

afterEach(() => {
    state.tabProblems.value = [];
    document.body.innerHTML = "";
    vi.clearAllMocks();
});

describe("the problems console", () => {
    it("shows a browser problem and its source when there are no open server problems", async () => {
        const view = openConsole([], { errors: 0, warnings: 0, cleared: 0 });
        state.tabProblems.value = [{ message: "Failed", source: "/build/assets/app.js:8:2" }];
        await view.vm.$nextTick();

        expect(document.body.querySelector("[data-browser-problems]")?.textContent).toContain("Failed");
        expect(document.body.querySelector("[data-browser-problems] code")?.textContent).toBe("/build/assets/app.js:8:2");
        expect(document.body.querySelector("[data-problem-pill]")?.textContent).toContain("1");
    });

    it("shows the filters above three open problems", async () => {
        const view = openConsole([
            problem("a", "error"),
            problem("b", "error"),
            problem("c", "error"),
            problem("d", "warning"),
        ]);
        await view.vm.$nextTick();

        expect(document.body.textContent).toContain("All 4");
        expect(document.body.textContent).toContain("Errors 3");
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
            items: [],
            previous: null,
            next: null,
            readKey: "r",
        };
        await view.vm.$nextTick();

        expect(document.body.textContent).toContain("No warnings");
    });
});
